<?php

namespace Advensys\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendOrderRequest extends FormRequest
{
	/**
	 * Get the validation rules that apply to the request.
	 *
	 * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
	 */
	public function rules(): array
	{
		return [
			'name'  => 'required|string',
			'phone' => 'required|min:18'
		];
	}

	public function messages(): array
	{
		return [
			'name.required'  => 'Не заполнено обязательное поле имя',
			'phone.required' => 'Не заполнено обязательное поле телефон',
			'phone.min:18'   => 'Поле Номер телефона не содержит в себе нужное количество символов'
		];
	}
}
