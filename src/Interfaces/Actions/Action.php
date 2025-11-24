<?php

namespace NightCommit\PHP\Route\Interfaces\Actions;

abstract class Action
{
    /**
     * @var null|Action $next
     */
    protected ?self $next = null;

    /**
     * triggers next handler if not null
     * @return null|self
     */
    public function handle(): ?self
    {
        return $this->next?->handle();
    }

    /**
     * @param self $next
     *
     * @return self;
     */
    public function setNext(self $next): self
    {
        return $this->next = $next;
    }
}
