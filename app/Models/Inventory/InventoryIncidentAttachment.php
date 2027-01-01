<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['inventory_incident_id', 'uploaded_by', 'file_path', 'original_name', 'mime_type', 'file_size'])]
class InventoryIncidentAttachment extends Model {}
