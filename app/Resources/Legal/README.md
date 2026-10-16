# Lavdin – právne dokumenty (Update 1)

Tento adresár je jediný zdroj právnych dokumentov pre webové zobrazenie.

- `source/*.docx` = schválený právny obsah. Obsah sa v Update 1 nemenil.
- `rendered/*.html` = technická webová konverzia 1:1 bez úpravy právneho významu/textu.
- `documents.php` = whitelist a metadáta dokumentov pre verejné routy.
- `.htaccess` = blokuje priame HTTP čítanie zdrojov; verejné zobrazenie ide iba cez controller a whitelist.

## Pravidlo pre ďalšie zmeny
Právny text sa neupravuje priamo vo view ani v renderovanom HTML. Pri schválenej novej verzii sa nahradí zdrojový DOCX, vytvorí sa nová renderovaná verzia a až následne sa rieši verzovanie/akceptácia podľa DB workflow.

## Dôležité
Update 1 zámerne NEPRIDÁVA DB tabuľky, migrácie, nový first-use modal ani DSA report formulár/API. Tie sú popísané v `PROGRAMMER_TODO_UPDATE1.md`.
