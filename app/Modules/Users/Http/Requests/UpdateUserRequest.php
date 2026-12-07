<?php

namespace App\Modules\Users\Http\Requests;

use App\Models\Role;
use App\Models\User;
use App\Models\Wilayah;
use App\Modules\Core\Rules\AlphanumericPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')->id ?? $this->route('user');

        return [
            'nama'       => ['required', 'string', 'max:150'],
            'username'   => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($userId)],
            'email'      => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($userId)],
            'role_id'    => ['required', 'exists:roles,id'],
            'wilayah_id' => ['nullable', 'exists:wilayah,id'],
            'password'   => ['nullable', 'string', new AlphanumericPassword()],
            'is_aktif'   => ['boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $role = Role::find($this->input('role_id'));
            if (!$role) {
                return;
            }

            $routeUser = $this->route('user');
            $effectiveWilayahId = $this->exists('wilayah_id')
                ? $this->input('wilayah_id')
                : ($routeUser instanceof User ? $routeUser->wilayah_id : null);

            if ($role->kode === 'surveyor') {
                if (empty($effectiveWilayahId)) {
                    $validator->errors()->add('wilayah_id', 'Surveyor wajib memiliki wilayah tugas.');
                } else {
                    $wilayah = Wilayah::find($effectiveWilayahId);
                    $hasKabupatenMaster = Wilayah::where('tingkat', Wilayah::TINGKAT_KABUPATEN_KOTA)->exists();
                    if ($wilayah && $hasKabupatenMaster && $wilayah->tingkat !== Wilayah::TINGKAT_KABUPATEN_KOTA) {
                        $validator->errors()->add(
                            'wilayah_id',
                            'Wilayah tugas Surveyor harus dipilih pada tingkat Kabupaten/Kota.'
                        );
                    }
                }
            } elseif (!empty($effectiveWilayahId)) {
                $validator->errors()->add(
                    'wilayah_id',
                    "Role {$role->nama} tidak boleh memiliki wilayah tugas (lihat semua wilayah)."
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'nama.required'     => 'Nama wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique'   => 'Username sudah dipakai user lain.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email sudah dipakai user lain.',
            'role_id.required'  => 'Role wajib dipilih.',
            'role_id.exists'    => 'Role tidak ditemukan.',
            'wilayah_id.exists' => 'Wilayah tidak ditemukan.',
        ];
    }
}