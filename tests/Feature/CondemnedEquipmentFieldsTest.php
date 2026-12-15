<?php

namespace Tests\Feature;

use App\Exports\CondemnedEquipmentExport;
use App\Models\CondemnedEquipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CondemnedEquipmentFieldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_certification_number_and_combined_findings_description_are_saved_and_displayed(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('condemned-equipment.create'))
            ->assertOk()
            ->assertSee('name="certification_no"', false)
            ->assertSeeText('Findings/ Description/ Remarks:')
            ->assertSee('name="description"', false)
            ->assertDontSee('name="findings"', false);

        $this->actingAs($admin)
            ->post(route('condemned-equipment.store'), $this->equipmentData())
            ->assertRedirect(route('condemned-equipment.index'));

        $equipment = CondemnedEquipment::firstOrFail();
        $this->assertSame('CERT-123', $equipment->certification_no);
        $this->assertSame('Laptop will not hold a charge.', $equipment->findings_description);

        $equipment->findings = 'Battery has failed testing.';
        $equipment->save();

        $export = new CondemnedEquipmentExport();
        $this->assertSame('Findings/ Description/ Remarks', $export->headings()[5]);
        $this->assertSame(
            "Battery has failed testing.\n\nLaptop will not hold a charge.",
            $export->collection()->first()[5]
        );

        $this->actingAs($admin)
            ->get(route('condemned-equipment.edit', $equipment))
            ->assertOk()
            ->assertSee('value="CERT-123"', false)
            ->assertSeeText('Findings/ Description/ Remarks:')
            ->assertSee('Battery has failed testing.')
            ->assertSee('Laptop will not hold a charge.');

        $this->actingAs($admin)
            ->get(route('condemned-equipment.show', $equipment))
            ->assertOk()
            ->assertSeeText('Certification No.')
            ->assertSeeText('CERT-123')
            ->assertSeeText('Findings/ Description/ Remarks:')
            ->assertSeeText('Battery has failed testing.')
            ->assertSeeText('Laptop will not hold a charge.');

        $this->view('condemned.pdf', [
            'equipments' => collect([$equipment]),
            'condemnedEquipment' => $equipment,
            'ksuLogoBase64' => '',
            'bpLogoBase64' => '',
        ])
            ->assertSee('@page { size: A4 portrait;', false)
            ->assertSee('class="cert-number"', false)
            ->assertSee('class="cert-title">CERTIFICATE OF EQUIPMENT CONDEMNATION', false)
            ->assertSeeText('Certification No.')
            ->assertSeeText('CERT-123')
            ->assertSeeText('Findings:')
            ->assertSeeText('Battery has failed testing.')
            ->assertSeeText('Selected IT Personnel')
            ->assertSeeText('Administrative Assistant III')
            ->assertSeeText('Information Systems Analyst I')
            ->assertSeeText('BRIAN S. CUNAL')
            ->assertSeeText('Information Technology Officer I')
            ->assertSeeText('ATTY. REYMAR G. PAN-OY')
            ->assertSeeText('Administrative Officer III')
            ->assertSeeText('ALLAN JANSEN N. MALAGGAY');

        $this->actingAs($admin)
            ->get(route('condemned-equipment.downloadCertificate', $equipment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->put(route('condemned-equipment.update', $equipment), $this->equipmentData([
                'certification_no' => 'CERT-456',
                'description' => 'Power supply failure confirmed.',
            ]))
            ->assertRedirect(route('condemned-equipment.index'));

        $this->assertDatabaseHas('condemned_equipments', [
            'id' => $equipment->id,
            'certification_no' => 'CERT-456',
            'findings' => null,
            'description' => 'Power supply failure confirmed.',
        ]);

        foreach (['SERIAL-001', 'CERT-456', 'Laptop', 'ICTO-DEPT'] as $search) {
            $this->actingAs($admin)
                ->get(route('condemned-equipment.index', ['search' => $search]))
                ->assertOk()
                ->assertSeeText('PROP-001');
        }

        $this->actingAs($admin)
            ->get(route('condemned-equipment.index', ['search' => 'PROP-001']))
            ->assertOk()
            ->assertSeeText('No condemned equipment found.');
    }

    private function createAdmin(): User
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'it_staff', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function equipmentData(array $overrides = []): array
    {
        return array_merge([
            'certification_no' => 'CERT-123',
            'property_no' => 'PROP-001',
            'item_name' => 'Laptop',
            'title' => 'Damaged laptop',
            'description' => 'Laptop will not hold a charge.',
            'it_personnel' => 'Selected IT Personnel',
            'equipment_type' => 'Laptop',
            'serial_no' => 'SERIAL-001',
            'department' => 'ICTO-DEPT',
            'priority' => 'Medium',
            'status' => 'Condemned',
        ], $overrides);
    }
}
