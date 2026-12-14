<?php

namespace App\Logging;

use App\Support\SensitiveDataRedactor;
use Monolog\LogRecord;

class RedactSensitiveData
{
    public function __invoke(LogRecord $record): LogRecord
    {
        $redactor = app(SensitiveDataRedactor::class);

        return $record->with(
            message: $redactor->redactString($record->message),
            context: $redactor->redact($record->context),
            extra: $redactor->redact($record->extra),
        );
    }
}
