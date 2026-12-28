test('inactive users are logged out from workspace routes', function (string $routeName): void {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertRedirect(route('login'))
        ->assertSessionHas(
            'error',
            'บัญชีของคุณถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ'
        );

    $this->assertGuest();
})->with([
    'workspace home' => 'workspace.index',
    'workspace curricula' => 'workspace.curricula.index',
    'workspace documents' => 'workspace.documents.index',
]);