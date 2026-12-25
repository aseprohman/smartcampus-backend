<?php

namespace Tests\Unit\Modules\Helpdesk;

use App\Modules\Helpdesk\Presentation\Http\Controllers\Ticketing\TicketInteractionController;
use App\Modules\Helpdesk\Presentation\Http\Requests\Operator\OperatorReplyTicketRequest;
use App\Modules\Helpdesk\Presentation\Http\Requests\Ticketing\ReplyTicketRequest;
use App\Modules\Helpdesk\Presentation\Http\Resources\Master\SlaPolicies\HelpdeskSlaPoliciesResource;
use App\Modules\Helpdesk\Presentation\Http\Resources\Master\TeamMembers\EligibleHelpdeskUserResource;
use App\Modules\Helpdesk\Presentation\Http\Resources\Operator\OperatorDashboardResource;
use App\Modules\Helpdesk\Presentation\Http\Resources\Operator\OperatorLookupsResource;
use App\Modules\Helpdesk\Presentation\Http\Resources\Ticketing\HelpdeskTicketsResource;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class HelpdeskFrontendContractTest extends TestCase
{
    public function test_ticket_and_sla_contracts_expose_typed_nested_data(): void
    {
        $ticket = HelpdeskTicketsResource::openApiSchema()['properties'];
        $sla = HelpdeskSlaPoliciesResource::openApiSchema()['properties'];

        self::assertSame(['array', 'null'], $ticket['messages']['type']);
        self::assertSame('object', $ticket['messages']['items']['type']);
        self::assertSame(['array', 'null'], $ticket['attachments']['type']);
        self::assertSame('object', $ticket['sla']['anyOf'][0]['type']);
        self::assertSame(['array', 'null'], $sla['targets']['type']);
        self::assertSame('object', $sla['targets']['items']['type']);
    }

    public function test_operator_and_team_lookup_contracts_are_typed(): void
    {
        $dashboard = OperatorDashboardResource::openApiSchema()['properties'];
        $lookups = OperatorLookupsResource::openApiSchema()['properties'];
        $eligibleUser = EligibleHelpdeskUserResource::openApiSchema()['properties'];

        self::assertSame('object', $dashboard['counts']['type']);
        self::assertSame('array', $dashboard['by_status']['type']);
        self::assertSame('array', $lookups['teams']['type']);
        self::assertSame('array', $lookups['members']['type']);
        self::assertSame('array', $eligibleUser['role_codes']['type']);
    }

    public function test_requester_cannot_submit_an_internal_note_but_operator_can(): void
    {
        $requesterRules = (new ReplyTicketRequest)->rules();
        $operatorRules = (new OperatorReplyTicketRequest)->rules();
        $payload = ['body' => 'Catatan untuk tim', 'visibility' => 'internal'];

        self::assertTrue(Validator::make($payload, $requesterRules)->fails());
        self::assertFalse(Validator::make($payload, $operatorRules)->fails());
    }

    public function test_routes_publish_stable_detail_reference_and_eligible_user_lookup(): void
    {
        $requesterDetail = Route::getRoutes()->getByName('helpdesk.tickets.show');
        $operatorDetail = Route::getRoutes()->getByName('helpdesk.operator.tickets.show');
        $eligibleUsers = Route::getRoutes()->getByName('helpdesk.master.teams.members.eligible-users');

        self::assertNotNull($requesterDetail);
        self::assertNotNull($operatorDetail);
        self::assertNotNull($eligibleUsers);
        self::assertSame('api/helpdesk/tickets/{ticketReference}', $requesterDetail->uri());
        self::assertSame('api/helpdesk/operator/tickets/{ticketReference}', $operatorDetail->uri());
        self::assertSame('api/helpdesk/master/teams/{teamId}/members/eligible-users', $eligibleUsers->uri());
    }

    public function test_requester_category_lookup_has_an_explicit_array_contract(): void
    {
        $response = TicketInteractionController::openApiResponses('categories')['200'];
        $data = $response['content']['application/json']['schema']['properties']['data'];

        self::assertSame('array', $data['type']);
        self::assertSame('object', $data['items']['type']);
        self::assertSame(['id', 'code', 'name', 'description'], $data['items']['required']);
    }
}
