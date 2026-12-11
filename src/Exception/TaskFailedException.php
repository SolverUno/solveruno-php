<?php

declare(strict_types=1);

namespace SolverUno\Exception;

use SolverUno\Task;

/**
 * solve() received a finished task with status "failed" (typically TASK_TIMEOUT or NO_PROVIDER).
 *
 * Failed tasks are not charged and are never retried automatically.
 */
final class TaskFailedException extends SolverUnoException
{
    public function __construct(private readonly Task $task, ?string $idempotencyKey = null)
    {
        $error = $task->error;
        $detail = $error === null ? '' : ': ' . ApiException::describe(null, $error->code, $error->message, $error->requestId);
        parent::__construct(sprintf('Task %s failed%s', $task->id, $detail));
        $this->idempotencyKey = $idempotencyKey;
    }

    public function getTask(): Task
    {
        return $this->task;
    }

    public function getErrorCode(): ?string
    {
        return $this->task->error?->code;
    }

    public function getErrorMessage(): ?string
    {
        return $this->task->error?->message;
    }
}
