<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Ichava\Contracts;

interface IconDriverInterface
{
    /**
     * Get all available icons
     *
     * @return array
     */
    public function all(): array;

    /**
     * Render an icon as SVG string
     *
     * @param string $name Icon name
     * @param array $attributes HTML attributes
     * @return string
     */
    public function render(string $name, array $attributes = []): string;

    /**
     * Check if an icon exists
     *
     * @param string $name Icon name
     * @return bool
     */
    public function has(string $name): bool;

    /**
     * Set configuration for the driver
     *
     * @param array $config
     * @return $this
     */
    public function setConfig(array $config): static;

    /**
     * Get configuration
     *
     * @return array
     */
    public function getConfig(): array;

    /**
     * Set the icon path
     *
     * @param string $path
     * @return $this
     */
    public function setIconPath(string $path): static;

    /**
     * Get the icon path
     *
     * @return string
     */
    public function getIconPath(): string;
}
