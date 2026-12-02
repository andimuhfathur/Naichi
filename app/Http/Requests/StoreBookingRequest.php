<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    /**
     * Menentukan apakah request diizinkan.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi data booking.
     */

    public function rules(): array
    {
        return [
            // Pilihan meja
            'table_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'table_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:cafe_tables,id',
            ],

            // Informasi pelanggan
            'customer_name' => [
                'required',
                'string',
                'max:150',
            ],

            'customer_phone' => [
                'required',
                'string',
                'max:25',
            ],

            'customer_email' => [
                'nullable',
                'email',
                'max:255',
            ],

            // Jadwal reservasi
            'starts_at' => [
                'required',
                'date',
                'after:now',
            ],

            'party_size' => [
                'required',
                'integer',
                'min:1',
                'max:100',
            ],

            // Pembayaran DP
            'payment_method' => [
                'required',
                'in:qris',
            ],

            // Catatan booking
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],

            // Pre-order bersifat opsional
            'preorder_items' => [
                'sometimes',
                'array',
                'min:1',
            ],

            'preorder_items.*.menu_id' => [
                'required_with:preorder_items',
                'integer',
                'exists:menus,id',
            ],

            'preorder_items.*.quantity' => [
                'required_with:preorder_items',
                'integer',
                'min:1',
                'max:100',
            ],

            'preorder_items.*.notes' => [
                'nullable',
                'string',
                'max:500',
            ],

            'preorder_items.*.options' => [
                'sometimes',
                'array',
            ],

            'preorder_items.*.options.*.menu_option_id' => [
                'required',
                'integer',
                'exists:menu_options,id',
            ],

            'preorder_items.*.options.*.quantity' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }


    /**
     * Pesan validasi dalam Bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            /*
            |--------------------------------------------------------------------------
            | Validasi Meja
            |--------------------------------------------------------------------------
            */

            'table_ids.required' =>
            'Meja wajib dipilih.',

            'table_ids.array' =>
            'Format pilihan meja tidak valid.',

            'table_ids.min' =>
            'Pilih minimal satu meja.',

            'table_ids.*.required' =>
            'ID meja wajib diisi.',

            'table_ids.*.integer' =>
            'ID meja harus berupa angka.',

            'table_ids.*.distinct' =>
            'Meja yang sama tidak boleh dipilih dua kali.',

            'table_ids.*.exists' =>
            'Salah satu meja tidak ditemukan.',

            /*
            |--------------------------------------------------------------------------
            | Validasi Pelanggan
            |--------------------------------------------------------------------------
            */

            'customer_name.required' =>
            'Nama pelanggan wajib diisi.',

            'customer_name.string' =>
            'Nama pelanggan harus berupa teks.',

            'customer_name.max' =>
            'Nama pelanggan maksimal 150 karakter.',

            'customer_phone.required' =>
            'Nomor telepon wajib diisi.',

            'customer_phone.max' =>
            'Nomor telepon maksimal 25 karakter.',

            'customer_email.email' =>
            'Format email tidak valid.',

            'customer_email.max' =>
            'Email maksimal 255 karakter.',

            /*
            |--------------------------------------------------------------------------
            | Validasi Jadwal
            |--------------------------------------------------------------------------
            */

            'starts_at.required' =>
            'Tanggal dan waktu reservasi wajib diisi.',

            'starts_at.date' =>
            'Format tanggal dan waktu reservasi tidak valid.',

            'starts_at.after' =>
            'Waktu reservasi harus berada di masa depan.',

            'party_size.required' =>
            'Jumlah pelanggan wajib diisi.',

            'party_size.integer' =>
            'Jumlah pelanggan harus berupa angka.',

            'party_size.min' =>
            'Jumlah pelanggan minimal satu orang.',

            'party_size.max' =>
            'Jumlah pelanggan maksimal 100 orang.',

            /*
            |--------------------------------------------------------------------------
            | Validasi Pembayaran
            |--------------------------------------------------------------------------
            */

            'payment_method.required' =>
            'Metode pembayaran wajib dipilih.',

            'payment_method.in' =>
            'Pembayaran DP booking saat ini hanya tersedia melalui QRIS.',

            /*
            |--------------------------------------------------------------------------
            | Validasi Catatan
            |--------------------------------------------------------------------------
            */

            'notes.string' =>
            'Catatan harus berupa teks.',

            'notes.max' =>
            'Catatan maksimal 1000 karakter.',


            'preorder_items.array' =>
            'Format daftar pre-order tidak valid.',

            'preorder_items.min' =>
            'Jika memilih pre-order, minimal satu menu harus dipilih.',

            'preorder_items.*.menu_id.required_with' =>
            'Menu pre-order wajib dipilih.',

            'preorder_items.*.menu_id.exists' =>
            'Menu yang dipilih tidak ditemukan.',

            'preorder_items.*.quantity.required_with' =>
            'Jumlah menu pre-order wajib diisi.',

            'preorder_items.*.quantity.min' =>
            'Jumlah menu minimal satu.',

            'preorder_items.*.quantity.max' =>
            'Jumlah menu maksimal 100.',

            'preorder_items.*.notes.max' =>
            'Catatan menu maksimal 500 karakter.',

            'preorder_items.*.options.array' =>
            'Format pilihan tambahan menu tidak valid.',

            'preorder_items.*.options.*.menu_option_id.required' =>
            'Pilihan tambahan wajib memiliki ID.',

            'preorder_items.*.options.*.menu_option_id.exists' =>
            'Pilihan tambahan tidak ditemukan.',

            'preorder_items.*.options.*.quantity.min' =>
            'Jumlah pilihan tambahan minimal satu.',

        ];
    }
}