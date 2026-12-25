<?php

namespace App\Core\Shared\Traits;

trait HasFactoryState
{
    public function active(): static
    {
        return $this->state(['is_active' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
