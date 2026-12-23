# ALINA code contracts

Do always follow code traditions.

## ALINA_BE PHP

Applivation entry point:
    server/srv/alina/App.php
ORM: 
    server/srv/alina/mvc/Model/_BaseAlinaModel.php
MVC folder:
    server/srv/alina/mvc
Current User:
    server/srv/alina/mvc/Model/CurrentUser.php
Security:
    server/srv/alina/Watcher.php
Applications which use ALINA:
    server/srv/alina_consumers
Web Public Dir:
    server/var/www
Web Sources for each Public DIr in "server/var/www:
    server/srv/alina_consumers/zero.home/.WwwDiff
Special attention to admin script (build public web source):
    admin/do/code/compile.wwwdiff.sh

## ../ALINA_FE - main UI core.

Current User:
Ajax Calls: 


## ../ALINA_V/010.d - mostly re-uses code from ALINA_FE

