-- A suíte roda contra Postgres, não SQLite: o lock que a conclusão de tarefa
-- usa (SELECT ... FOR UPDATE) é ignorado pelo SQLite, e o teste passaria sem
-- provar nada. Banco separado para a suíte nunca encostar no de trabalho.
CREATE DATABASE tarefas_teste;
GRANT ALL PRIVILEGES ON DATABASE tarefas_teste TO tarefas;
