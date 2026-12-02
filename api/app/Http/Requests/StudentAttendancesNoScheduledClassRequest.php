<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class StudentAttendancesNoScheduledClassRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'institution_id' => 'required',
            'institution_class_id' => 'required',
            'education_grade_id' => 'required',
            // POCOR-9955: attendance of a non-editable Academic Period cannot be changed
            'academic_period_id' => ['required', Rule::exists('academic_periods', 'id')->where('editable', 1)],
            'day_id' => 'required',
            'attendance_period_id' => 'required',
            'subject_id' => 'required',
        ];
    }


    /**
     * POCOR-9955
     *
     * @return array
     */
    public function messages()
    {
        return [
            'academic_period_id.exists' => 'Academic Period is invalid or not editable.',
        ];
    }

    /**
     * @param Validator $validator
     */
    protected function failedValidation(Validator $validator)
    {
        $errors = (new ValidationException($validator))->errors();
        throw new HttpResponseException(
            response()->json(
                [
                    'message' => "Unsuccessful.",
                    'Enter Required fields' => $errors,
                ],
                JsonResponse::HTTP_UNPROCESSABLE_ENTITY
            )
        );
    }
}
