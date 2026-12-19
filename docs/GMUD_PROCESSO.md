# Processo de Gestão de Mudanças (GMUD)

Este repositório utiliza GitHub Issues como mecanismo de gestão de mudanças.

Toda alteração significativa no sistema deve ser registrada através de uma **GMUD**.

## Fluxo de Mudança

1. Abertura da Issue utilizando o template **GMUD**
2. Análise técnica da solicitação
3. Aprovação da mudança
4. Implementação da alteração
5. Validação
6. Encerramento da issue

## Regras

- Toda mudança deve possuir uma GMUD associada
- O número da GMUD deve ser referenciado no Pull Request
- Alterações críticas devem possuir plano de rollback

## Nome de Branch

Formato:

gmud/{numero-da-issue}-{descricao}

Exemplo:

gmud/42-corrigir-botoes-premium

## Pull Request

O Pull Request deve referenciar a issue:

Closes #42

## Fluxo final:

Solicitação de mudança
        ↓
Issue GMUD
        ↓
Análise técnica
        ↓
Aprovação
        ↓
Branch gmud/x
        ↓
Pull Request
        ↓
Merge
        ↓
Encerramento