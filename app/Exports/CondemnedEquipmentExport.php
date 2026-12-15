<?php

namespace App\Exports;

use App\Models\CondemnedEquipment;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CondemnedEquipmentExport implements FromCollection, WithHeadings
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return CondemnedEquipment::select(
            'ticket_number',
            'certification_no',
            'property_no',
            'item_name',
            'title',
            'findings',
            'description',
            'equipment_type',
            'brand_model',
            'serial_no',
            'category',
            'department',
            'it_personnel',
            'client_name',
            'priority',
            'contact', // Corrected: Using the 'contact' column from your migration
            'status',
            'date_submitted',
            'date_condemned' 
        )->get()->map(static function (CondemnedEquipment $equipment) {
            return [
                $equipment->ticket_number,
                $equipment->certification_no,
                $equipment->property_no,
                $equipment->item_name,
                $equipment->title,
                $equipment->findings_description,
                $equipment->equipment_type,
                $equipment->brand_model,
                $equipment->serial_no,
                $equipment->category,
                $equipment->department,
                $equipment->it_personnel,
                $equipment->client_name,
                $equipment->priority,
                $equipment->contact,
                $equipment->status,
                $equipment->date_submitted,
                $equipment->date_condemned,
            ];
        });
    }

    /**
     * Define the spreadsheet headers.
     */
    public function headings(): array
    {
        return [
            'Ticket Number',
            'Certification No.',
            'Property No',
            'Item Name',
            'Title',
            'Findings/ Description/ Remarks',
            'Equipment Type',
            'Brand / Model',
            'Serial No',
            'Category',
            'Department',
            'IT Personnel',
            'Client Name',
            'Priority',
            'Contact Info',
            'Status',
            'Date Submitted',
            'Date Condemned',
        ];
    }
}