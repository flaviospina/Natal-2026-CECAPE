<?php
// app/roster.php
// Relação das pessoas, pelo NOME DA PASTA de cada uma (sem o " - ok" do final).
//   folder   = nome da pasta como está no servidor
//   name     = como a pessoa é chamada na página ("Feliz Natal, Profª. Aline!")
//   title    = 'Prof.' / 'Profª.' para professores; null para funcionários
//   category = 'professor' ou 'funcionario'
// Para corrigir um tratamento ou nome ANTES de organizar, edite aqui.
// Depois de organizado, corrija direto no banco (colunas title e display_name).
declare(strict_types=1);

$prof  = static fn (string $folder, string $name): array =>
    ['folder' => $folder, 'name' => $name, 'title' => 'Prof.', 'category' => 'professor'];
$profa = static fn (string $folder, string $name): array =>
    ['folder' => $folder, 'name' => $name, 'title' => 'Profª.', 'category' => 'professor'];
$func  = static fn (string $folder, string $name): array =>
    ['folder' => $folder, 'name' => $name, 'title' => null, 'category' => 'funcionario'];

return [
    // ---------------- Professores ----------------
    $profa('Aline', 'Aline'),
    $profa('Ana Paula', 'Ana Paula'),
    $profa('Anete', 'Anete'),
    $profa('Ângela', 'Ângela'),
    $profa('Argentina', 'Argentina'),
    $profa('Camila Juncasen', 'Camila'),
    $profa('Cintia', 'Cintia'),
    $profa('Cristiane Janaina', 'Cristiane'),
    $profa('Cristina Silvestre', 'Cristina'),
    $prof('David', 'David'),
    $profa('Débora', 'Débora'),
    $profa('Elci', 'Elci'),                 // CONFERIR: Prof. ou Profª.?
    $profa('Erica Garrido', 'Erica'),
    $profa('Erika Romanholo', 'Erika'),
    $profa('Evelin', 'Evelin'),
    $profa('Fabiana Vieira', 'Fabiana'),
    $profa('Giane Florêncio', 'Giane'),
    $profa('Isabel', 'Isabel'),
    $profa('Jaqueline', 'Jaqueline'),
    $profa('Karine Cassalho', 'Karine'),
    $profa('Lia', 'Lia'),
    $profa('Liliam', 'Liliam'),
    $profa('Maiberte', 'Maiberte'),         // CONFERIR: Prof. ou Profª.?
    $profa('Marcela Aline', 'Marcela'),
    $prof('Marcio', 'Marcio'),
    $profa('Maria Madalena', 'Maria Madalena'),
    $profa('Marilda', 'Marilda'),
    $profa('Marina', 'Marina'),
    $profa('Mônica Aparecida Toneli Matias', 'Mônica'),
    $prof('Nilson', 'Nilson'),
    $prof('Nilson 2', 'Nilson'),            // CONFERIR: outro Nilson ou segunda versão?
    $profa('Patrícia Aparecida', 'Patrícia'),
    $profa('Patrícia NAEI', 'Patrícia'),
    $profa('Silvana de Santis', 'Silvana'),
    $profa('Soraia', 'Soraia'),
    $profa('Taiane', 'Taiane'),
    $profa('Thainá', 'Thainá'),
    $profa('Thais', 'Thais'),
    $profa('Valéria', 'Valéria'),
    $profa('Valquiria', 'Valquiria'),
    $profa('Vanessa Umemura', 'Vanessa'),

    // ---------------- Funcionários ----------------
    $func('Armanda', 'Armanda'),
    $func('Carlão', 'Carlão'),
    $func('Dna Therezinha', 'Dona Therezinha'),
    $func('Erilane', 'Erilane'),
    $func('Geni', 'Geni'),
    $func('Júlio', 'Júlio'),
    $func('Luiz', 'Luiz'),
    $func('Marcelo', 'Marcelo'),
    $func('Marcos Gomes', 'Marcos'),
    $func('Marta', 'Marta'),
    $func('Oswaldo', 'Oswaldo'),
    $func('Robson', 'Robson'),
    $func('Silvana', 'Silvana'),
    $func('Sr. Carlos', 'Sr. Carlos'),
    $func('Tiago', 'Tiago'),
    // "Glaucicleide - não fazer" fica de fora: pastas com "não fazer" são ignoradas.
];
