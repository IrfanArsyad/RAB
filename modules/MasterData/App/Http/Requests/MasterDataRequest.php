<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dasar bersama seluruh form master data.
 *
 * Satu Request menangani create dan update sekaligus: aturannya identik kecuali
 * pengecualian `unique` untuk baris yang sedang diedit, dan izin yang dicek
 * mengikuti metode HTTP.
 */
abstract class MasterDataRequest extends FormRequest
{
    /** Nama modul di tabel `modules`, dipakai untuk cek izin. */
    abstract protected function moduleName(): string;

    /** Nama parameter route yang membawa model saat update. */
    abstract protected function routeParameter(): string;

    public function authorize(): bool
    {
        $action = $this->isMethod('POST') ? 'create' : 'update';

        return $this->user()?->hasPermission($action, $this->moduleName()) ?? false;
    }

    protected function editing(): ?Model
    {
        $model = $this->route($this->routeParameter());

        return $model instanceof Model ? $model : null;
    }

    /**
     * Aturan kode: wajib, pendek, tanpa spasi, dan unik kecuali terhadap
     * dirinya sendiri saat diedit.
     *
     * @return array<int, mixed>
     */
    protected function codeRules(string $table, int $max = 30): array
    {
        return [
            'required',
            'string',
            'max:'.$max,
            'regex:/^[A-Za-z0-9._\-\/]+$/',
            Rule::unique($table, 'code')->ignore($this->editing()?->getKey())->whereNull('deleted_at'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode hanya boleh berisi huruf, angka, titik, strip, garis bawah, dan garis miring.',
            'code.unique' => 'Kode ini sudah dipakai.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode',
            'name' => 'nama',
            'description' => 'keterangan',
            'is_active' => 'status aktif',
            'order' => 'urutan',
            'type' => 'jenis',
            'npwp' => 'NPWP',
            'contact_person' => 'narahubung',
            'phone' => 'telepon',
            'email' => 'email',
            'address' => 'alamat',
            'city' => 'kota',
            'payment_term_days' => 'termin pembayaran',
            'notes' => 'catatan',
        ];
    }
}
