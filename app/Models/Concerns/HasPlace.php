<?php

namespace App\Models\Concerns;

use App\Models\Area;
use App\Services\Text;

/** For anything with an address in Bangladesh: shops, customers' addresses and orders. */
trait HasPlace
{
    /** The whole address in one line, smallest place first, in the language of the page. */
    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->address,
            $this->word_number ? __('Ward :n', ['n' => Text::num($this->word_number)]) : null,
            ...Area::names($this),
            $this->district ? __($this->district) : null,
            $this->division && $this->division !== $this->district ? __($this->division) : null,
            $this->postcode,
            $this->country ? __($this->country) : null,
        ])->filter()->implode(', ');
    }
}
