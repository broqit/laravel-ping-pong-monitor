<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicIncidentsPageTest extends TestCase
{
    public function test_guest_can_view_public_incidents_page(): void
    {
        $response = $this->get(route('incidents.public'));

        $response
            ->assertOk()
            ->assertSee('Recent Incidents');
    }
}
