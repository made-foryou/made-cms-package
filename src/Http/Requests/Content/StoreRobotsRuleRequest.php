<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Validation\Rule;
use Made\CmsPackage\Content\Data\NewRobotsRule;
use Made\CmsPackage\Http\Cms\SitemapLinks;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * "Regel toevoegen" on the screen of the sitemap: the path (from / or *, without spaces or #, which starts a comment
 * in robots.txt), for whom (every robot, Googlebot, Bingbot or a name of its own) and a note on one line. What the
 * rule does in Google is AddRobotsRule's to refuse.
 */
final class StoreRobotsRuleRequest extends LauncherRequest
{
    /** "Eigen naam…": the robot is the name typed below the choice. */
    public const string OWN = 'eigen';

    /** The robots the choice offers by name, after every robot (*). */
    public const array BOTS = ['Googlebot', 'Bingbot'];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:255', 'regex:/^[\/*][^\s#]*$/'],
            'user_agent' => ['required', 'string', Rule::in(['*', ...self::BOTS, self::OWN])],
            'user_agent_name' => ['nullable', 'required_if:user_agent,'.self::OWN, 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'note' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n]/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'path.required' => $this->text('path_required'),
            'path.max' => $this->text('path_long'),
            'path.regex' => $this->text('path_format'),
            'path.string' => $this->text('path_format'),
            'user_agent.required' => $this->text('bot'),
            'user_agent.in' => $this->text('bot'),
            'user_agent.string' => $this->text('bot'),
            'user_agent_name.required_if' => $this->text('name_required'),
            'user_agent_name.max' => $this->text('name_format'),
            'user_agent_name.regex' => $this->text('name_format'),
            'user_agent_name.string' => $this->text('name_format'),
            'note.max' => $this->text('note_format'),
            'note.not_regex' => $this->text('note_format'),
            'note.string' => $this->text('note_format'),
        ];
    }

    public function toData(): NewRobotsRule
    {
        $agent = $this->string('user_agent')->toString();
        $note = $this->input('note');

        return new NewRobotsRule(
            $agent === self::OWN ? $this->string('user_agent_name')->toString() : $agent,
            $this->string('path')->toString(),
            is_string($note) ? $note : null,
            $this->editorId(),
        );
    }

    public function group(): string
    {
        return SitemapLinks::group($this->input('groep'));
    }

    protected function getRedirectUrl(): string
    {
        return SitemapLinks::screen($this->group(), SitemapLinks::ROBOTS);
    }

    private function text(string $key): string
    {
        return (string) __('made-cms-package::sitemap.screen.robots.errors.'.$key);
    }
}
