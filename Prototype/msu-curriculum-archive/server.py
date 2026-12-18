#!/usr/bin/env python3
"""Local prototype server for the MSU curriculum document archive."""

import datetime
import hashlib
import json
import os
import re
import zipfile
import xml.etree.ElementTree as ET
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import urlparse


PROJECT_ROOT = Path(__file__).resolve().parent
DATA_DIR = PROJECT_ROOT / 'data'
EXCEL_NAMESPACES = {
    'main': 'http://schemas.openxmlformats.org/spreadsheetml/2006/main',
    'rel': 'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
    'pkg': 'http://schemas.openxmlformats.org/package/2006/relationships',
}

FIELD_MAP = {
    1: 'rowNo',
    2: 'faculty',
    3: 'program',
    4: 'degree',
    5: 'academicCommittee',
    6: 'councilApproved',
    7: 'ministryAcknowledged',
    8: 'gpCertified',
    9: 'kksCertified',
    10: 'remarks',
    11: 'gpUrl',
    12: 'kksUrl',
}


def get_excel_column_number(cell_reference: str) -> int:
    """Convert an Excel column reference (for example, 'AB12') to a number."""
    column_match = re.match(r'[A-Z]+', cell_reference or '')
    column_number = 0

    for column_letter in column_match.group(0) if column_match else '':
        column_number = column_number * 26 + ord(column_letter) - 64

    return column_number


def parse_excel_workbook(file_path: Path) -> dict:
    """Read curriculum rows and source metadata from an .xlsx workbook."""
    with zipfile.ZipFile(file_path) as workbook_archive:
        archive_names = set(workbook_archive.namelist())
        workbook_xml = ET.fromstring(workbook_archive.read('xl/workbook.xml'))
        relationships_xml = ET.fromstring(
            workbook_archive.read('xl/_rels/workbook.xml.rels')
        )
        relationship_targets = {
            relationship.attrib['Id']: relationship.attrib['Target']
            for relationship in relationships_xml.findall(
                'pkg:Relationship', EXCEL_NAMESPACES
            )
        }

        worksheet_paths = []
        for worksheet in workbook_xml.findall(
            'main:sheets/main:sheet', EXCEL_NAMESPACES
        ):
            relationship_id = worksheet.attrib.get(
                f"{{{EXCEL_NAMESPACES['rel']}}}id", ''
            )
            worksheet_path = relationship_targets.get(relationship_id, '')
            worksheet_path = worksheet_path.lstrip('/')

            if not worksheet_path.startswith('xl/'):
                worksheet_path = 'xl/' + worksheet_path

            worksheet_paths.append(
                (worksheet.attrib.get('name', ''), worksheet_path)
            )

        shared_strings = []
        if 'xl/sharedStrings.xml' in archive_names:
            shared_strings_xml = ET.fromstring(
                workbook_archive.read('xl/sharedStrings.xml')
            )
            for shared_string in shared_strings_xml.findall(
                'main:si', EXCEL_NAMESPACES
            ):
                shared_strings.append(
                    ''.join(
                        text_node.text or ''
                        for text_node in shared_string.findall(
                            './/main:t', EXCEL_NAMESPACES
                        )
                    )
                )

        custom_number_formats = {}
        date_style_ids = set()
        if 'xl/styles.xml' in archive_names:
            styles_xml = ET.fromstring(workbook_archive.read('xl/styles.xml'))
            number_formats = styles_xml.find(
                'main:numFmts', EXCEL_NAMESPACES
            )

            if number_formats is not None:
                for number_format in number_formats.findall(
                    'main:numFmt', EXCEL_NAMESPACES
                ):
                    custom_number_formats[int(number_format.attrib['numFmtId'])] = (
                        number_format.attrib.get('formatCode', '')
                    )

            cell_formats = styles_xml.find('main:cellXfs', EXCEL_NAMESPACES)
            built_in_date_formats = set(
                list(range(14, 23))
                + list(range(27, 37))
                + list(range(50, 59))
            )

            if cell_formats is not None:
                for style_index, cell_format in enumerate(
                    cell_formats.findall('main:xf', EXCEL_NAMESPACES)
                ):
                    number_format_id = int(
                        cell_format.attrib.get('numFmtId', '0')
                    )
                    number_format_code = custom_number_formats.get(
                        number_format_id, ''
                    )

                    if number_format_id in built_in_date_formats or (
                        number_format_code
                        and re.search(r'[ymd]', number_format_code, re.I)
                    ):
                        date_style_ids.add(style_index)

        def read_cell_value(cell) -> str:
            cell_type = cell.attrib.get('t', '')
            style_index = int(cell.attrib.get('s', '0'))
            value_element = cell.find('main:v', EXCEL_NAMESPACES)

            if cell_type == 'inlineStr':
                return ''.join(
                    text_node.text or ''
                    for text_node in cell.findall('.//main:t', EXCEL_NAMESPACES)
                )

            if value_element is None:
                return ''

            raw_value = value_element.text or ''

            if cell_type == 's':
                try:
                    return shared_strings[int(raw_value)]
                except Exception:
                    return raw_value

            if cell_type == 'b':
                return 'TRUE' if raw_value == '1' else 'FALSE'

            if style_index in date_style_ids:
                try:
                    excel_date = datetime.datetime(1899, 12, 30) + datetime.timedelta(
                        days=float(raw_value)
                    )
                    return excel_date.strftime('%d %b %y').lstrip('0')
                except Exception:
                    return raw_value

            try:
                numeric_value = float(raw_value)
                if numeric_value.is_integer():
                    return str(int(numeric_value))
            except Exception:
                pass

            return raw_value

        rows_by_sheet = {}
        for sheet_name, worksheet_path in worksheet_paths:
            if worksheet_path not in archive_names:
                continue

            worksheet_xml = ET.fromstring(
                workbook_archive.read(worksheet_path)
            )
            worksheet_rows = []
            sheet_data = worksheet_xml.find(
                'main:sheetData', EXCEL_NAMESPACES
            )

            if sheet_data is None:
                rows_by_sheet[sheet_name] = worksheet_rows
                continue

            for row_element in sheet_data.findall(
                'main:row', EXCEL_NAMESPACES
            ):
                row_values = {}

                for cell in row_element.findall('main:c', EXCEL_NAMESPACES):
                    column_number = get_excel_column_number(
                        cell.attrib.get('r', '')
                    )
                    if column_number:
                        row_values[column_number] = read_cell_value(cell)

                worksheet_rows.append(
                    (int(row_element.attrib.get('r', '0')), row_values)
                )

            rows_by_sheet[sheet_name] = worksheet_rows

    main_sheet_name = (
        'ชีต1'
        if 'ชีต1' in rows_by_sheet
        else next(iter(rows_by_sheet.keys()), '')
    )
    if not main_sheet_name:
        raise ValueError('ไม่พบชีตข้อมูลในไฟล์ Excel')

    main_sheet_rows = rows_by_sheet.get(main_sheet_name, [])
    curriculum_records = []

    for excel_row_number, cell_values in main_sheet_rows:
        if excel_row_number == 1:
            continue

        field_values = {
            field_name: cell_values.get(column_number, '')
            for column_number, field_name in FIELD_MAP.items()
        }
        if not any(str(value).strip() for value in field_values.values()):
            continue

        row_number = field_values['rowNo'] or str(len(curriculum_records) + 1)
        curriculum_records.append({
            'rowNo': row_number,
            'faculty': field_values['faculty'],
            'program': field_values['program'],
            'degree': field_values['degree'],
            'academicCommittee': field_values['academicCommittee'],
            'councilApproved': field_values['councilApproved'],
            'ministryAcknowledged': field_values['ministryAcknowledged'],
            'gpCertified': field_values['gpCertified'],
            'kksCertified': field_values['kksCertified'],
            'remarks': field_values['remarks'],
            'gpUrl': field_values['gpUrl'],
            'kksUrl': field_values['kksUrl'],
            'sourceRow': excel_row_number,
            'sourceSheet': main_sheet_name,
            'sourceFile': file_path.name,
        })

    if not curriculum_records:
        raise ValueError(f'ไม่พบข้อมูลหลักสูตรในชีต {main_sheet_name}')

    additional_suggestions = []
    for sheet_name, worksheet_rows in rows_by_sheet.items():
        if sheet_name == 'ชีต1':
            continue

        for excel_row_number, cell_values in worksheet_rows:
            if excel_row_number == 1:
                continue

            suggestion_text = ' '.join(
                str(cell_values.get(column_number, '')).strip()
                for column_number in sorted(cell_values)
                if str(cell_values.get(column_number, '')).strip()
            )
            if suggestion_text:
                additional_suggestions.append({
                    'sourceNo': str(len(additional_suggestions) + 1),
                    'program': suggestion_text,
                    'sourceRow': excel_row_number,
                    'sourceSheet': sheet_name,
                })

    file_stat = file_path.stat()
    source_fingerprint = hashlib.sha256(file_path.read_bytes()).hexdigest()
    modified_at = datetime.datetime.fromtimestamp(
        file_stat.st_mtime
    ).astimezone().isoformat(timespec='seconds')

    return {
        'sheetName': main_sheet_name,
        'sourceFile': file_path.name,
        'importedAt': datetime.datetime.now().isoformat(timespec='seconds'),
        'records': curriculum_records,
        'additionalProgrammeSuggestions': additional_suggestions,
        'metadata': {
            'source': 'xlsx',
            'sourceFile': file_path.name,
            'mainSheet': main_sheet_name,
            'recordCount': len(curriculum_records),
            'suggestionCount': len(additional_suggestions),
            'sourceSizeBytes': file_stat.st_size,
            'sourceModifiedAt': modified_at,
            'sourceFingerprint': source_fingerprint,
        },
    }


def get_curriculum_source_data():
    """Return workbook data, or the bundled seed data when no workbook exists."""
    DATA_DIR.mkdir(exist_ok=True)
    excel_files = sorted(
        file_path
        for file_path in DATA_DIR.glob('*.xlsx')
        if not file_path.name.startswith('~$')
    )

    if len(excel_files) > 1:
        return {
            'error': 'พบไฟล์ Excel มากกว่าหนึ่งไฟล์ในโฟลเดอร์ data กรุณาเก็บไว้เพียงไฟล์เดียว',
            'files': [file_path.name for file_path in excel_files],
        }, 409

    if excel_files:
        try:
            return parse_excel_workbook(excel_files[0]), 200
        except Exception as error:
            return {'error': f'อ่านไฟล์ Excel ไม่สำเร็จ: {error}'}, 500

    seed_file_path = PROJECT_ROOT / 'assets' / 'js' / 'seed-data.js'
    seed_file_content = seed_file_path.read_text(encoding='utf-8')
    seed_match = re.search(
        r'window\.MSU_SOURCE_DATA\s*=\s*(\{.*\})\s*;?',
        seed_file_content,
        re.S,
    )
    if not seed_match:
        return {'error': 'ไม่พบข้อมูลตั้งต้นใน seed-data.js'}, 500

    seed_data = json.loads(seed_match.group(1))
    seed_data.setdefault('metadata', {})['source'] = 'seed'
    return seed_data, 200


class Handler(SimpleHTTPRequestHandler):
    """Serve project files and the local data APIs."""

    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=str(PROJECT_ROOT), **kwargs)

    def send_json_response(
        self, payload: dict, status_code: int = 200, no_store: bool = False
    ):
        response_body = json.dumps(payload, ensure_ascii=False).encode('utf-8')
        self.send_response(status_code)
        self.send_header('Content-Type', 'application/json; charset=utf-8')
        self.send_header('Content-Length', str(len(response_body)))
        if no_store:
            self.send_header('Cache-Control', 'no-store')
        self.end_headers()
        self.wfile.write(response_body)

    def do_GET(self):
        request_path = urlparse(self.path).path

        if request_path == '/api/source-data':
            payload, status_code = get_curriculum_source_data()
            self.send_json_response(payload, status_code, no_store=True)
            return

        if request_path == '/api/health':
            excel_files = [
                file_path.name
                for file_path in DATA_DIR.glob('*.xlsx')
                if not file_path.name.startswith('~$')
            ]
            self.send_json_response({
                'ok': True,
                'dataFolder': str(DATA_DIR),
                'excelFiles': excel_files,
            })
            return

        super().do_GET()

    def log_message(self, format_string, *arguments):
        print('[MSU Archive] ' + format_string % arguments)


if __name__ == '__main__':
    DATA_DIR.mkdir(exist_ok=True)
    port = int(os.environ.get('MSU_PORT', '8080'))
    server = ThreadingHTTPServer(('127.0.0.1', port), Handler)

    print('\nระบบสืบค้นเอกสารรับรองหลักสูตร')
    print(f'Open: http://127.0.0.1:{port}')
    print(f'Excel folder: {DATA_DIR}')
    print('Press Ctrl+C to stop.\n')

    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print('\nServer stopped.')
    finally:
        server.server_close()
