<?php /** @var string $title @var string $description @var string $link @var string $selfUrl @var \Illuminate\Support\Collection $items */ ?>
{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
<title><![CDATA[{{ $title }}]]></title>
<link>{{ $link }}</link>
<atom:link href="{{ $selfUrl }}" rel="self" type="application/rss+xml" />
<description><![CDATA[{{ $description }}]]></description>
<language>fr-fr</language>
<lastBuildDate>{{ now()->format(DATE_RSS) }}</lastBuildDate>
@foreach ($items as $item)
<item>
<title><![CDATA[{{ $item['title'] }}]]></title>
<link>{{ $item['link'] }}</link>
<guid isPermaLink="true">{{ $item['guid'] }}</guid>
@if (! empty($item['description']))
<description><![CDATA[{{ $item['description'] }}]]></description>
@endif
<pubDate>{{ $item['pubDate']->format(DATE_RSS) }}</pubDate>
@if (! empty($item['image']))
<enclosure url="{{ $item['image'] }}" type="{{ $item['imageType'] }}" length="0" />
@endif
</item>
@endforeach
</channel>
</rss>
