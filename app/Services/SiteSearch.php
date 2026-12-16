<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\ForumTopic;
use App\Models\InterviewQuestion;
use App\Models\LearningMaterial;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SiteSearch
{
    public const MIN_LENGTH = 2;

    public const PER_TYPE = 5;

    /**
     * Grouped results: [['type' => ..., 'items' => [['title', 'subtitle', 'url', 'type'], ...]], ...].
     * Each query repeats the visibility rules of its catalog, so search never reveals hidden content.
     */
    public function search(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return [];
        }

        $users = User::query()
            ->whereNull('blocked_at')
            ->whereNotNull('username')
            ->whereDoesntHave('profile', fn ($query) => $query->where('is_public', false))
            ->whereDoesntHave('roles', fn ($query) => $query->whereIn('slug', ['administrator', 'moderator']));

        $groups = [
            'challenges' => $this->results(
                Challenge::currentlyPublished()->whereRelation('category', 'is_active', true),
                ['title', 'summary'], $term,
                fn (Challenge $item) => [$item->title, null, route('challenges.show', $item)]),
            'projects' => $this->results(Project::discoverable(), ['title', 'summary'], $term,
                fn (Project $item) => [$item->title, null, route('projects.show', $item)]),
            'materials' => $this->results(
                LearningMaterial::published()->whereRelation('category', 'is_active', true),
                ['title', 'summary'], $term,
                fn (LearningMaterial $item) => [$item->title, null, route('academy.show', $item)]),
            'questions' => $this->results(
                InterviewQuestion::published()->whereRelation('category', 'is_active', true),
                ['question'], $term,
                fn (InterviewQuestion $item) => [Str::limit($item->question, 150), null, route('interview.show', $item)]),
            'topics' => $this->results(
                ForumTopic::where('is_hidden', false)->whereRelation('category', 'is_active', true),
                ['title', 'body'], $term,
                fn (ForumTopic $item) => [$item->title, null, route('forum.show', $item)]),
            'users' => $this->results($users, ['name', 'username'], $term,
                fn (User $user) => [$user->name, '@'.$user->username, route('profiles.show', $user->username)]),
        ];

        $result = [];
        foreach ($groups as $type => $items) {
            if ($items === []) {
                continue;
            }
            $result[] = [
                'type' => $type,
                'items' => array_map(fn (array $item) => [
                    'title' => $item[0],
                    'subtitle' => $item[1],
                    'url' => $item[2],
                    'type' => $type,
                ], $items),
            ];
        }

        return $result;
    }

    private function results(Builder $query, array $columns, string $term, callable $map): array
    {
        // Treat % and _ typed by the user as literal characters, not LIKE wildcards.
        // An explicit ESCAPE char behaves the same on MySQL and SQLite.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query
            ->where(function (Builder $query) use ($columns, $pattern) {
                foreach ($columns as $column) {
                    $query->orWhereRaw($query->getGrammar()->wrap($column)." like ? escape '!'", [$pattern]);
                }
            })
            ->latest('id')
            ->limit(self::PER_TYPE)
            ->get()
            ->map($map)
            ->all();
    }
}
