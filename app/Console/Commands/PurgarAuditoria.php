<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgarAuditoria extends Command
{
    protected $signature = 'ark:auditoria-purgar';

    protected $description = 'Elimina los registros de auditoría más antiguos que la retención configurada';

    public function handle(): int
    {
        $limite = now()->subDays(config('ark.auditoria_dias'));
        $n = DB::table('audit_logs')->where('created_at', '<', $limite)->delete();
        $this->info("Registros eliminados: {$n}");

        return self::SUCCESS;
    }
}
