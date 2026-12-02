<?php

namespace Shaqi\SpamFilter\PanelSections;

use Botble\Base\PanelSections\PanelSection;
use Botble\Base\PanelSections\PanelSectionItem;

class SpamFilterPanelSection extends PanelSection
{
    public function setup(): void
    {
        $this
            ->setId('settings.spam-filter')
            ->setTitle(trans('plugins/spam-filter::spam-filter.panel.title'))
            ->withDescription(trans('plugins/spam-filter::spam-filter.panel.description'))
            ->withPriority(500)
            ->withItems([
                $this->item('general', 'ti ti-settings', 1),
                $this->item('content', 'ti ti-text-size', 2),
                $this->item('detection', 'ti ti-scan', 3),
                $this->item('links', 'ti ti-link', 4),
                $this->item('rate', 'ti ti-gauge', 5),
                $this->item('progressive', 'ti ti-alert-triangle', 6),
                $this->item('whitelist', 'ti ti-list-check', 7),
                $this->item('blocklist', 'ti ti-ban', 8),
                $this->item('cloudflare', 'ti ti-cloud', 9),
                $this->item('alerts', 'ti ti-bell', 10),
                $this->item('stop_forum_spam', 'ti ti-message-report', 11),
                $this->item('abuseipdb', 'ti ti-database-search', 12),
                $this->item('dnsbl', 'ti ti-list-search', 13),
                $this->item('tools', 'ti ti-tools', 14),
                $this->item('logs', 'ti ti-list', 15),
            ]);
    }

    protected function item(string $group, string $icon, int $priority): PanelSectionItem
    {
        $url = match ($group) {
            'general' => route('spam-filter.settings'),
            'tools' => route('spam-filter.tools.index'),
            default => route('spam-filter.settings.group', $group),
        };

        return PanelSectionItem::make('spam_filter_'.$group)
            ->setTitle(trans("plugins/spam-filter::spam-filter.groups.{$group}.title"))
            ->withIcon($icon)
            ->withDescription(trans("plugins/spam-filter::spam-filter.groups.{$group}.description"))
            ->withPriority($priority)
            ->withUrl($url)
            ->withPermission('spam-filter.settings');
    }
}
