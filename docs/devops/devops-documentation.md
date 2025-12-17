<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

# DevOps Documentation

> DevOps related information for setting up / debug / maintain the application.

## Table of contents

- [Environment variables](#environment-variables)
    - [Application related environment variables](#application-related-environment-variables)
    - [TAO related environment variables](#tao-related-environment-variables)
    - [Solar related environment variables](#solar-related-environment-variables)
    - [Scoring Engine related environment variables](#scoring-engine-related-environment-variables)
    - [Messenger related environment variables](#messenger-related-environment-variables)
    - [GCP related environment variables](#gcp-related-environment-variables)
    - [Environment Management environment variables](#environment-management-environment-variables)
- [Application setup steps](#application-setup-steps)
- [Using Symfony Messenger](#using-symfony-messenger)
- [Useful commands](#useful-commands)
- [Application logs](#application-logs)

## Environment variables

The application is using the [Symfony Dotenv Component](https://symfony.com/doc/current/components/dotenv.html) to 
handle the environment variables. If the requested variable doesn't exist on the system, the application will load from 
the `.env` file, located in the root folder of the project.

For more information about the order of loading `.env` files please refer to the official documentation.

### Application related environment variables

| Environment variable | Description                                                                                                                                        |
|----------------------|----------------------------------------------------------------------------------------------------------------------------------------------------|
| APP_ENV              | Application environment (`dev` or `prod`)                                                                                                          |
| APP_DEBUG            | Application debug mode (`true`/`false`)                                                                                                            |
| APP_SECRET           | Application secret                                                                                                                                 |
| APP_ROUTE_PREFIX     | Application route prefix [default: `null`]. For details, please check the following: [Applying custom route prefix](#applying-custom-route-prefix) |
| DATABASE_URL         | Database url in the following format: `mysql://<username>:<password>@<host>:<port>/<database>`                                                     |

### Scoring Engine related environment variables

| Environment variable                  | Description                                                                               |
|---------------------------------------|-------------------------------------------------------------------------------------------|
| SCORING_ENGINE_COMPONENT_IDENTIFIERS  | Comma-separated list of component identifiers to filter the components added to each item |

### Solar related environment variables

| Environment variable                    | Description                                                                                                                                 |
|-----------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------|
| SOLAR_DELIVER_BASE_URL                  | Base URL of Solar Deliver                                                                                                                   |
| SOLAR_DELIVER_OAUTH2_CLIENT_CREDENTIALS | OAuth2 credentials for Solar Deliver (Expected value format: `[{"tenantId":"1","clientId":"ms-client-id-for-ss","clientSecret":"secret"}]`) |

### Messenger related environment variables

| Environment variable                           | Description                                      |
|------------------------------------------------|--------------------------------------------------|
| MESSENGER_AGS_DSN                              | Messenger DSN for AGS messages                   |
| MESSENGER_AGS_QUEUE_TOPIC                      | AGS topic name                                   |
| MESSENGER_AGS_QUEUE_SUBSCRIPTION               | AGS subscription name                            |
| MESSENGER_SCORES_DSN                           | Messenger DSN for scores messages                |
| MESSENGER_SCORES_QUEUE_TOPIC                   | Scores topic name                                |
| MESSENGER_SCORES_QUEUE_SUBSCRIPTION            | Scores subscription name                         |
| MESSENGER_SUBMISSIONS_DSN                      | Messenger DSN for submission messages            |
| MESSENGER_SUBMISSIONS_QUEUE_TOPIC              | Submissions topic name                           |
| MESSENGER_SUBMISSIONS_QUEUE_SUBSCRIPTION       | Submissions subscription name                    |
| MESSENGER_FAILURES_DSN                         | Messenger DSN for failure messages               |
| MESSENGER_FAILURES_QUEUE_TOPIC                 | Failures topic name                              |
| MESSENGER_FAILURES_QUEUE_SUBSCRIPTION          | Failures subscription name                       |
| MESSENGER_GRADER_DELIVERIES_DSN                | Messenger DSN for grader delivery messages       |
| MESSENGER_GRADER_DELIVERIES_QUEUE_TOPIC        | Deliveries topic name                            |
| MESSENGER_GRADER_RESPONSES_DSN                 | Messenger DSN for grader response messages       |
| MESSENGER_GRADER_RESPONSES_QUEUE_TOPIC         | Responses topic name                             |
| MESSENGER_GRADER_EXECUTIONS_DSN                | Messenger DSN for grader execution messages      |
| MESSENGER_GRADER_EXECUTIONS_QUEUE_SUBSCRIPTION | Executions subscription name                     |
| MESSENGER_GRADER_SCORES_DSN                    | Messenger DSN for grader scores messages         |
| MESSENGER_GRADER_SCORES_QUEUE_SUBSCRIPTION     | Scores subscription name                         |
| MESSENGER_GRADER_MANUAL_RESULTS_DSN            | Messenger DSN for grader manual results messages |
| MESSENGER_GRADER_MANUAL_RESULTS_QUEUE_TOPIC    | Manual results topic name                        |

### GCP related environment variables

| Environment variable                        | Description                             |
|---------------------------------------------|-----------------------------------------|
| GOOGLE_CLOUD_PROJECT                        | Google Cloud project ID                 |
| GOOGLE_APPLICATION_CREDENTIALS              | Path for the JSON key file              |
| GOOGLE_CLOUD_STORAGE_BUCKET_NAME            | Storage name                            |
| GOOGLE_CLOUD_STORAGE_PREFIX                 | Prefix of storage                       |
| GOOGLE_CLOUD_STORAGE_SOLAR_BUCKET_NAME      | Solar storage name                      |
| GOOGLE_CLOUD_STORAGE_SOLAR_PREFIX           | Prefix of Solar storage                 |
| GOOGLE_CLOUD_STORAGE_SOLAR_DELIVERY_PREFIX  | Prefix of Solar storage with deliveries |
| GOOGLE_CLOUD_STORAGE_SOLAR_RESULTS_PREFIX   | Prefix of Solar storage with results    |


### Environment Management environment variables

| Environment variable           | Description                     |
|--------------------------------|---------------------------------|
| AUTH_SERVER_BASE_URL           | Base URL of the Auth Server     |
| AUTH_SERVER_GATEWAY_TIMEOUT    | Timeout for Auth Server gateway |
| AUTH_SERVER_TOKEN_REQUEST_PATH | Token request path              |
| EM_SIDECAR_HOST                | Sidecar host                    |
| EM_SIDECAR_PORT                | Sidecar port                    |
| LTI_GATEWAY_URL                | LTI gateway URL                 |

## Application setup steps

- Install dependencies with Composer

```bash
$ composer install --optimize-autoloader
```

- Optimize composer autoloader

```bash
$ composer dump-autoload --optimize --no-dev --classmap-authoritative
```

- Create database with Doctrine

```bash
$ bin/console doctrine:database:create
``` 

- Create database schema with Doctrine

```bash
$ bin/console doctrine:schema:create
```

- Run database migration with Doctrine

```bash
$ bin/console doctrine:migrations:migrate -n
```

## Applying custom route prefix

Custom route prefix can be defined via `APP_ROUTE_PREFIX` application environment. If you do so, please make sure to 
include the leading slash character, **but NO trailing slash**.

Example:

```dotenv
APP_ROUTE_PREFIX=/backend
```

To apply the changes, you need to clear the application cache:
```bash
$ bin/console cache:clear [--env=dev|prod]
```

To verify the changes:
```bash
$ bin/console debug:router [--env=dev|prod]
```

## Using Symfony Messenger

If you need more information about a specific command, please use the `--help`.

- Setup transports to be able to receive messages
```bash
$ bin/console messenger:setup-transports
```

- Consume messages from a transport:
```bash
$ bin/console messenger:consume [<transport>...] [-vvv] [--limit] [--memory-limit] [--time-limit]
```

Example: `bin/console messenger:consume deliveries deliveryExecutions -vvv`

Available transports:
- `deliveries`
- `deliveryExecutions`
- `failures` - it contains all the failed messages

Available options:
- `-v|-vv|-vvv`: Increase the verbosity of messages: 1 for normal output, 2 for more verbose output and 3 for debug
- `--limit=LIMIT`: Limit the number of received messages
- `--memory-limit=MEMORY-LIMIT`: The memory limit the worker can consume
- `--time-limit=TIME-LIMIT`: The time limit in seconds the worker can run

- Show failed messages:
```bash
$ bin/console messenger:failed:show
```

- Remove failed message from the transport with ID `<id>`:
```bash
$ bin/console messenger:failed:remove <id>
```

## Useful commands

- Clear application cache

```bash
$ bin/console cache:clear [--env=dev|prod]
```

- Refresh Doctrine metadata cache

```bash
$ bin/console doctrine:cache:clear-metadata
```

- Refresh Doctrine query cache

```bash
$ bin/console doctrine:cache:clear-query
```

- Refresh Doctrine result cache

```bash
$ bin/console doctrine:cache:clear-result
```

- Current migration status

```bash
$ bin/console doctrine:migrations:status
```

## Application logs

Application logs are populated to `stdout`
