module.exports = {
    apps: [
        {
        name: 'queue-worker',
        script: 'php8.3',
        args: 'artisan queue:work',
        cwd: '/home/acoficum-datahub/htdocs/datahub.acoficum.org',
        instances: 1,
        exec_mode: 'fork',
        env: {
            NODE_ENV: 'production'
        },
        // Reintentos y manejo de errores
        max_memory_restart: '500M',
        restart_delay: 3000,
        autorestart: true,
        
        // Logs
        error_file: 'storage/logs/pm2-queue-error.log',
        out_file: 'storage/logs/pm2-queue-out.log',
        log_date_format: 'YYYY-MM-DD HH:mm:ss Z',
        
        // Timeout para shutdown graceful
        kill_timeout: 5000,
        listen_timeout: 3000,
        
        // Opcional: descomenta si quieres reiniciar en cambios de archivos
        // watch: ['app', 'config'],
        // ignore_watch: ['node_modules', 'storage', 'bootstrap/cache'],
        }
    ]
};
