<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TableColumn extends Model
{
    use HasCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'dynamic_table_id',
        'name',
        'column_name',
        'type',
        'options',
        'is_required',
        'is_searchable',
        'is_sortable',
        'show_in_list',
        'order',
        'is_active',
        'is_unique',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_searchable' => 'boolean',
        'is_sortable' => 'boolean',
        'show_in_list' => 'boolean',
        'is_active' => 'boolean',
        'is_unique' => 'boolean',
        'order' => 'integer',
        'options' => 'array',
    ];

    // Relationships
    public function dynamicTable()
    {
        return $this->belongsTo(DynamicTable::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeShowInList($query)
    {
        return $query->where('show_in_list', true);
    }

    public function scopeSearchable($query)
    {
        return $query->where('is_searchable', true);
    }

    public function scopeSortable($query)
    {
        return $query->where('is_sortable', true);
    }

    public function getTypeLabelAttribute()
    {
        $labels = [
            // Auto Increment
            'increments' => '🔢 ID Auto Increment (INT)',
            'bigincrements' => '🔢 ID Auto Increment (BIGINT)',
            'smallincrements' => '🔢 ID Auto Increment (SMALLINT)',
            'tinyincrements' => '🔢 ID Auto Increment (TINYINT)',

            // String Types
            'string' => '📝 Text Pendek (VARCHAR)',
            'char' => '📝 Text Fixed Length (CHAR)',
            'text' => '📄 Text Panjang (TEXT)',
            'mediumtext' => '📄 Text Medium (MEDIUMTEXT)',
            'longtext' => '📄 Text Sangat Panjang (LONGTEXT)',

            // Numeric Types
            'integer' => '🔢 Angka Bulat (INT)',
            'bigint' => '🔢 Angka Bulat Besar (BIGINT)',
            'smallint' => '🔢 Angka Bulat Kecil (SMALLINT)',
            'tinyint' => '🔢 Angka Bulat Sangat Kecil (TINYINT)',
            'unsignedinteger' => '🔢 Angka Bulat Positif (UNSIGNED INT)',
            'unsignedbigint' => '🔢 Angka Bulat Besar Positif (UNSIGNED BIGINT)',
            'unsignedsmallint' => '🔢 Angka Bulat Kecil Positif (UNSIGNED SMALLINT)',
            'unsignedtinyint' => '🔢 Angka Bulat Sangat Kecil Positif (UNSIGNED TINYINT)',
            'decimal' => '💰 Angka Desimal (DECIMAL)',
            'unsigneddecimal' => '💰 Angka Desimal Positif (UNSIGNED DECIMAL)',
            'float' => '💯 Angka Pecahan (FLOAT)',
            'double' => '💯 Angka Pecahan Presisi Tinggi (DOUBLE)',

            // Date/Time Types
            'date' => '📅 Tanggal (DATE)',
            'time' => '🕐 Waktu (TIME)',
            'datetime' => '📅 Tanggal & Waktu (DATETIME)',
            'timestamp' => '⏰ Timestamp (TIMESTAMP)',
            'timestamptz' => '🌍 Timestamp dengan Timezone (TIMESTAMPTZ)',
            'year' => '📅 Tahun (YEAR)',

            // Boolean
            'boolean' => '✅ Ya/Tidak (BOOLEAN)',

            // Special Types
            'enum' => '📋 Pilihan Terbatas (ENUM)',
            'json' => '🗂️ Data JSON',
            'jsonb' => '🗂️ Data JSON Binary (PostgreSQL)',

            // Binary & Files
            'binary' => '📁 Data Binary (BLOB)',
            'longbinary' => '📁 Data Binary Besar (LONGBLOB)',
            'file' => '📎 File Upload',
            'image' => '🖼️ Image Upload',

            // Identifiers
            'uuid' => '🆔 UUID (Universal Unique ID)',
            'ulid' => '🆔 ULID (Sortable Unique ID)',

            // Network
            'ipaddress' => '🌐 IP Address',
            'macaddress' => '📱 MAC Address',

            // Geometry (MySQL 5.7+)
            'geometry' => '📐 Geometry Data',
            'point' => '📍 Point Coordinates',
            'linestring' => '📏 Line String',
            'polygon' => '🔷 Polygon',
            'multipoint' => '📍 Multiple Points',
            'multilinestring' => '📏 Multiple Lines',
            'multipolygon' => '🔷 Multiple Polygons',
            'geometrycollection' => '📐 Geometry Collection',

            // Form Input Types
            'email' => '📧 Email Address',
            'url' => '🔗 URL/Link',
            'password' => '🔒 Password (Encrypted)',

            // UI Components
            'select' => '📋 Dropdown Select',
            'radio' => '⚪ Radio Button',
            'checkbox' => '☑️ Checkbox',
        ];

        return $labels[$this->type] ?? $this->type;
    }

    /**
     * Check if table has auto increment column
     */
    private function hasAutoIncrementColumn($tableName)
    {
        try {
            // Get table information from MySQL
            $result = \DB::select("SHOW COLUMNS FROM `{$tableName}` WHERE Extra LIKE '%auto_increment%'");

            return count($result) > 0;
        } catch (\Exception $e) {
            // If table doesn't exist or other error, return false
            return false;
        }
    }
}
