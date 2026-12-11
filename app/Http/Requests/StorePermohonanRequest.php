<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePermohonanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // form publik
    }

    protected function prepareForValidation(): void
    {
        // terima 0812..., 62812..., +62 812...; simpan hanya bagian setelah 62
        $wa = preg_replace('/\D/', '', (string) $this->input('nomor_wa'));
        $this->merge(['nomor_wa' => preg_replace('/^(62|0)+/', '', $wa)]);
    }

    public function rules(): array
    {
        $c = config('plotting');
        $file = fn (string $jenis) => [
            'required', 'file', 'max:' . $c['upload_max_kb'],
            'extensions:' . implode(',', $c['upload'][$jenis]['ext']),   // ekstensi nama file
            'mimetypes:' . implode(',', $c['upload'][$jenis]['mime']),   // isi file sebenarnya
        ];

        return [
            'website' => ['prohibited'], // honeypot: manusia tidak melihat field ini
            'nama_pemohon' => ['required', 'string', 'max:200'],
            'nama_kuasa' => ['required', 'string', 'max:200'],
            'nomor_wa' => ['required', 'regex:/^8\d{7,11}$/'],
            'wilayah_id' => ['bail', 'required', 'integer', Rule::exists('wilayah', 'id')],
            'kecamatan_id' => ['bail', 'required', 'integer',
                Rule::exists('kecamatan', 'id')->where('wilayah_id', (int) $this->input('wilayah_id'))],
            'desa_id' => ['bail', 'required', 'integer',
                Rule::exists('desa', 'id')->where('kecamatan_id', (int) $this->input('kecamatan_id'))],
            'jenis_hak' => ['required', Rule::in($c['jenis_hak'])],
            'nomor_hak' => ['required', 'digits:5'],
            'nomor_su' => ['required', 'digits:5'],
            'tahun_su' => ['required', 'integer', 'between:1900,' . now()->year],
            'keperluan' => ['required', Rule::in($c['keperluan'])],
            'file_su' => $file('su'),
            'file_koordinat' => $file('koordinat'),
        ];
    }

    public function messages(): array
    {
        $mb = intdiv(config('plotting.upload_max_kb'), 1024);

        return [
            'required' => ':attribute wajib diisi.',
            'nomor_wa.regex' => 'Nomor WA tidak valid. Awali dengan 8, tanpa 0 (contoh: 81234567890).',
            'digits' => ':attribute harus :digits angka.',
            'string' => ':attribute tidak valid.',
            'max' => ':attribute terlalu panjang.',
            'file_su.max' => "Ukuran berkas SU maksimal {$mb} MB.",
            'file_koordinat.max' => "Ukuran berkas koordinat maksimal {$mb} MB.",
            'extensions' => 'Jenis berkas :attribute tidak diizinkan.',
            'mimetypes' => 'Isi berkas :attribute tidak sesuai dengan jenisnya.',
            'uploaded' => 'Berkas :attribute gagal diunggah, kemungkinan terlalu besar.',
            'exists' => ':attribute tidak valid.',
            'in' => ':attribute tidak valid.',
            'integer' => ':attribute tidak valid.',
            'between' => ':attribute harus antara :min dan :max.',
            'prohibited' => 'Permintaan ditolak.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_pemohon' => 'Nama pemohon', 'nama_kuasa' => 'Nama kuasa', 'nomor_wa' => 'Nomor WA',
            'wilayah_id' => 'Wilayah', 'kecamatan_id' => 'Kecamatan', 'desa_id' => 'Desa/kelurahan',
            'jenis_hak' => 'Jenis hak', 'nomor_hak' => 'Nomor hak', 'nomor_su' => 'Nomor SU',
            'tahun_su' => 'Tahun SU', 'keperluan' => 'Keperluan',
            'file_su' => 'SU', 'file_koordinat' => 'koordinat',
        ];
    }
}
