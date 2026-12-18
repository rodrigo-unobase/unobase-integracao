<?php

// Para sites sem Composer: require __DIR__ . '/unobase/autoload.php';
spl_autoload_register(function ($classe) {
    $prefixo = 'Unobase\\Conector\\';
    if (strpos($classe, $prefixo) === 0) {
        $arquivo = __DIR__ . '/src/' . str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
        if (is_file($arquivo)) {
            require $arquivo;
        }
    }
});
