# Relatórios Gerenciais de Chamados (`ticketreports`) — GLPI

Plugin de painel analítico, indicadores de desempenho (KPIs), matriz mensal e exportação gerencial de chamados para **GLPI 10.0+ / 11 / 12**.

## Funcionalidades Principais

* **Controle de Permissões por Perfil:** Aba dedicada em *Administração > Perfis > Indicadores de Chamados* (permissão de Leitura) com suporte a múltiplas entidades.
* **Filtros Dinâmicos e Seletor de Seções:**
  * Período personalizado (com atalhos rápidos: *Este Mês*, *Mês Passado*, *Este Ano*, *Últimos 12 Meses*).
  * **Seleção múltipla de entidades** com opção de **Excluir selecionadas** (modo inverso).
  * Filtros por Status, Tipo, Categoria, Técnico, Grupo Técnico e busca por palavra-chave.
  * Escolha de quais blocos exibir na tela e no PDF (KPIs, Matriz Mensal, Resumos, Gráficos, Ranking e Detalhamento).
* **Indicadores (KPIs):** Total de chamados, Em aberto/fila, Solucionados/fechados, Tempo Médio de Solução (MTTR Líquido descontando tempo em espera e Bruto), Cumprimento de SLA e Satisfação (CSAT).
* **Análises e Gráficos Interativos (ECharts):**
  * Matriz Mensal por Entidade com linha de totais gerais e filtro instantâneo na tela.
  * Resumo Mensal e Resumo por Entidade.
  * Gráficos de Evolução Mensal, Distribuição por Status, Top 5 Categorias e Chamados por Entidade.
  * Ranking Top 10 Técnicos Solucionadores com taxa de resolução e MTTR líquido.
* **Exportação e Impressão:**
  * **CSV** (UTF-8 com BOM, compatível com Excel).
  * **Planilha ODF (`.ods`)** gerada nativamente em PHP puro, sem dependências externas.
  * **PDF / Impressão** otimizada em paisagem (A4 landscape) com cabeçalho executivo.

## Requisitos

* GLPI `>= 10.0.0` (compatível com GLPI 11 e 12)
* PHP `>= 8.0` com extensão `zip` habilitada (para exportação `.ods`)

## Instalação

1. Copie a pasta `ticketreports` para o diretório `plugins/` da sua instalação do GLPI.
2. Ajuste as permissões para o usuário do servidor web (`chown -R www-data:www-data /var/www/glpi/plugins/ticketreports`).
3. Acesse **Configurar > Plug-ins**, instale e ative o **Relatórios Gerenciais**.
4. Libere o acesso em **Administração > Perfis** na aba **Indicadores de Chamados**.
