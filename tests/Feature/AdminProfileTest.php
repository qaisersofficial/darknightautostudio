<?php

use App\Filament\Pages\EditProfile;
use App\Support\AvatarImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('a photo is cut square, shrunk and kept in the database', function () {
    $user = staff();

    Livewire::actingAs($user)->test(EditProfile::class)
        ->fillForm(['photo' => UploadedFile::fake()->image('me.png', 900, 600)])
        ->call('save')
        ->assertHasNoFormErrors();

    $avatar = base64_decode((string) $user->refresh()->avatar);
    $info = getimagesizefromstring($avatar);

    expect([$info[0], $info[1], $info['mime']])->toBe([256, 256, 'image/jpeg'])
        ->and($user->getFilamentAvatarUrl())->toStartWith('data:image/jpeg;base64,')
        ->and($user->toArray())->not->toHaveKey('avatar')
        ->and($user->app_authentication_secret)->not->toBeNull();

    Livewire::actingAs($user)->test(EditProfile::class)
        ->fillForm(['remove_photo' => true])
        ->call('save');

    expect($user->refresh()->avatar)->toBeNull();
});

test('a file that is not a photo is refused', function () {
    $user = staff();

    Livewire::actingAs($user)->test(EditProfile::class)
        ->fillForm(['photo' => UploadedFile::fake()->createWithContent('me.jpg', '<?php echo 1;')])
        ->call('save')
        ->assertHasFormErrors(['photo']);

    expect($user->refresh()->avatar)->toBeNull()
        ->and(fn () => AvatarImage::encode(__FILE__))->toThrow(InvalidArgumentException::class);
});

test('name, email and password are changed on the same screen', function () {
    $user = staff();

    Livewire::actingAs($user)->test(EditProfile::class)
        ->fillForm([
            'name' => 'New Name', 'email' => 'new@example.com',
            'password' => 'a-much-longer-password', 'passwordConfirmation' => 'a-much-longer-password',
            'currentPassword' => 'password',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $user->refresh();

    expect([$user->name, $user->email])->toBe(['New Name', 'new@example.com'])
        ->and(Hash::check('a-much-longer-password', $user->password))->toBeTrue()
        ->and($user->app_authentication_secret)->not->toBeNull();
});

test('changing the email needs the current password', function () {
    Livewire::actingAs(staff())->test(EditProfile::class)
        ->fillForm(['email' => 'new@example.com'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);
});
