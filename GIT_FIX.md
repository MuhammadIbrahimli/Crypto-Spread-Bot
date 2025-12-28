# Исправление ошибок Git

## Проблема 1: `fatal: unable to connect to cache daemon`

Эта ошибка связана с Git credential helper. Исправление:

```bash
# Отключить credential helper (если не нужен)
git config --global --unset credential.helper

# Или использовать другой helper
git config --global credential.helper manager-core
```

## Проблема 2: `fatal: refusing to merge unrelated histories`

Эта ошибка возникает при попытке объединить две несвязанные истории Git.

### Решение 1: Разрешить объединение несвязанных историй

```bash
git pull origin main --allow-unrelated-histories
```

Если возникнут конфликты, разрешите их и сделайте commit:

```bash
git add .
git commit -m "Merge unrelated histories"
```

### Решение 2: Если вы хотите перезаписать удаленный репозиторий (ОСТОРОЖНО!)

```bash
# Сначала сделайте backup!
git push origin main --force
```

### Решение 3: Если вы хотите начать с чистого листа

```bash
# Удалить удаленный репозиторий
git remote remove origin

# Добавить заново
git remote add origin <your-repo-url>

# Принудительно отправить (перезапишет удаленный репозиторий)
git push -u origin main --force
```

## Рекомендуемый порядок действий:

1. **Исправить credential helper:**
```bash
git config --global credential.helper manager-core
```

2. **Разрешить объединение несвязанных историй:**
```bash
git pull origin main --allow-unrelated-histories
```

3. **Если есть конфликты, разрешите их и закоммитьте:**
```bash
git add .
git commit -m "Merge unrelated histories"
git push origin main
```

4. **Если все прошло успешно, добавьте файлы:**
```bash
git add .
git commit -m "Initial commit: Arbi Scanner project"
git push origin main
```

