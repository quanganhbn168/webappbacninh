<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

/** Own picture, name, email and password, from the menu under the avatar. */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getAvatarFormComponent(),
            $this->getNameFormComponent(),
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
        ]);
    }

    /** Kept out of the image library: it belongs to the account, not to the site's content. */
    protected function getAvatarFormComponent(): Component
    {
        return FileUpload::make('avatar')
            ->label('Ảnh đại diện')
            ->avatar()
            ->imageEditor()
            ->circleCropper()
            ->disk('public')
            ->directory('avatars')
            ->visibility('public')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(5120);
    }

    protected function getNameFormComponent(): Component
    {
        return parent::getNameFormComponent()->helperText('Tên này hiện ở dòng "Tác giả" của các bài bạn viết.');
    }
}
