<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\AvatarImage;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use SensitiveParameter;

/**
 * Each person's own name, email, password, photo and two-factor login. Changing
 * the email or password asks for the current password.
 */
class EditProfile extends BaseEditProfile
{
    private bool $photoChanged = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Image::make(fn (): string => (string) $this->staff()->getFilamentAvatarUrl(), 'Your current photo')
                ->imageSize(96)
                ->visible(fn (): bool => $this->staff()->avatar !== null),
            FileUpload::make('photo')->label('New photo')
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                // Shrunk in the browser first, so large phone photos upload fast.
                ->automaticallyResizeImagesMode('cover')
                ->automaticallyResizeImagesToWidth('512')
                ->automaticallyResizeImagesToHeight('512')
                // Not stored as a file: it is resized and kept in the database.
                ->storeFiles(false)
                ->helperText('A JPEG, PNG or WebP up to 5 MB. The middle of the picture is used.'),
            Checkbox::make('remove_photo')->label('Remove my photo')
                ->visible(fn (): bool => $this->staff()->avatar !== null),
            $this->getNameFormComponent(),
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(#[SensitiveParameter] array $data): array
    {
        $photo = $data['photo'] ?? null;

        if ($photo instanceof TemporaryUploadedFile) {
            try {
                $data['avatar'] = AvatarImage::encode($photo->getRealPath());
            } catch (InvalidArgumentException $problem) {
                throw ValidationException::withMessages(['data.photo' => $problem->getMessage()]);
            }
        } elseif ($data['remove_photo'] ?? false) {
            $data['avatar'] = null;
        }

        $this->photoChanged = array_key_exists('avatar', $data);
        unset($data['photo'], $data['remove_photo']);

        return $data;
    }

    /** The photo in the top bar is only drawn when the page loads. */
    protected function getRedirectUrl(): ?string
    {
        return $this->photoChanged ? static::getUrl() : null;
    }

    private function staff(): User
    {
        /** @var User */
        return $this->getUser();
    }
}
