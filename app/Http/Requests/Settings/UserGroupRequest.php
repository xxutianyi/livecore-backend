<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserGroupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewRoomAdmin');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', Rule::unique('user_groups')->ignore($this->route('group'))],
            'room_ids' => [Rule::requiredUnless($this->user()->can('viewAdmin')), 'array'],
            'room_ids.*' => ['required', 'uuid', 'exists:live_rooms,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => '分组名称',
            'room_ids' => '授权直播间',
            'room_ids.*' => '授权直播间'
        ];
    }
}
