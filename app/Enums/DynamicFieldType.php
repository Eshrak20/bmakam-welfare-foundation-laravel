<?php

namespace App\Enums;

enum DynamicFieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Number = 'number';
    case Email = 'email';
    case Phone = 'phone';
    case Date = 'date';
    case Select = 'select';
    case MultiSelect = 'multi_select';
    case Radio = 'radio';
    case Checkbox = 'checkbox';
    case FileUpload = 'file_upload';
    case ImageUpload = 'image_upload';
    case Url = 'url';
    case RichText = 'rich_text';
}
