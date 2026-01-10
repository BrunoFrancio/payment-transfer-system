<?php

namespace App\Logging;

use Monolog\Formatter\JsonFormatter;
use Monolog\Formatter\LineFormatter;

class CustomizeFormatter
{
    /**
     * Customize the given logger instance.
     */
    public function __invoke($logger): void
    {
        $useJson = $this->shouldUseJsonFormat();

        foreach ($logger->getHandlers() as $handler) {
            if ($useJson) {
                $handler->setFormatter(new JsonFormatter());
            } else {
                $handler->setFormatter(new LineFormatter(
                    format: "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n",
                    dateFormat: 'Y-m-d H:i:s',
                    allowInlineLineBreaks: true,
                    ignoreEmptyContextAndExtra: false,
                ));
            }
        }
    }

    /**
     * Determina se deve usar formato JSON baseado em variáveis de ambiente.
     */
    private function shouldUseJsonFormat(): bool
    {
        // Verifica variáveis de ambiente explícitas via config
        $logFormat = config('logging.json_format');
        $logJson = config('logging.json_enabled');

        if ($logFormat === 'json' || $logJson === true || $logJson === 'true') {
            return true;
        }

        // Em produção, usa JSON por padrão
        if (app()->environment('production')) {
            return true;
        }

        return false;
    }
}
