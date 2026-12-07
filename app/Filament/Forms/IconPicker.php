<?php

namespace App\Filament\Forms;

use App\Support\Icons;
use Filament\Forms\Components\Field;
use Illuminate\Validation\Rule;

/**
 * Picks an icon of the site's set (see App\Support\Icons) by looking at it: a grid of
 * drawings, searched by their English name.
 */
class IconPicker extends Field
{
    protected string $view = 'filament.forms.icon-picker';

    protected bool $brandsFirst = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Biểu tượng')->rule(Rule::in(array_keys(Icons::all())));
    }

    /** Brand logos at the top of the grid, for fields that mostly need them. */
    public function brandsFirst(): static
    {
        $this->brandsFirst = true;

        return $this;
    }

    public function showsBrandsFirst(): bool
    {
        return $this->brandsFirst;
    }
}
