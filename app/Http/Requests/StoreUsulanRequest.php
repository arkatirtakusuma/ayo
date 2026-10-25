<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUsulanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isWarga();
    }

    public function rules(): array
    {
        return [
            'permasalahan' => 'required|string|min:20|max:2000',
            'manfaat' => 'nullable|string|max:1000',
            'uraian_kelompok_sasaran' => 'nullable|string|max:500',

            'sasaran_miskin' => 'nullable|boolean',
            'sasaran_difabel' => 'nullable|boolean',
            'sasaran_anak' => 'nullable|boolean',
            'sasaran_perempuan' => 'nullable|boolean',
            'sasaran_lansia' => 'nullable|boolean',

            'lokasi_pekerjaan_teks' => 'required|string|max:500',
            'contact_person' => 'nullable|string|max:100',
            'contact_hp' => 'nullable|string|max:20',

            'id_kategori_item' => 'required|exists:kategori_item,id',
            'id_item_kamus' => 'nullable|exists:item_kamus_usulan,id',

            'lokasi_pelapor_lat' => 'nullable|numeric|between:-90,90',
            'lokasi_pelapor_lng' => 'nullable|numeric|between:-180,180',
            'lokasi_pelapor_akurasi' => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'permasalahan.required' => 'Ceritakan usulan Anda.',
            'permasalahan.min' => 'Ceritakan minimal 20 karakter agar petugas memahami konteks.',
            'lokasi_pekerjaan_teks.required' => 'Sebutkan lokasi pekerjaan yang diusulkan.',
            'id_kategori_item.required' => 'Pilih kategori usulan.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        throw (new \Illuminate\Validation\ValidationException($validator))
            ->redirectTo(route('warga.usulan.input'));
    }
}