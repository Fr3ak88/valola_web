<?php

namespace App\Http\Controllers\Projectplannung;

use App\Http\Controllers\Controller;
use App\Models\Projectplannung\Project;
use App\Models\Projectplannung\ProjectNote;
use App\Models\TimeTracking\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'tab' => 'nullable|in:current,archive',
            'sort' => 'nullable|in:name,status,priority,due_date',
            'direction' => 'nullable|in:asc,desc',
        ]);
        $tab = $data['tab'] ?? 'current';
        $sort = $data['sort'] ?? 'name';
        $direction = $data['direction'] ?? 'asc';
        $projects = Project::on('tenant')->when(
            $tab === 'archive',
            fn ($query) => $query->where('status', 'completed'),
            fn ($query) => $query->where('status', '!=', 'completed'),
        );

        if ($sort === 'priority') {
            $projects->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 ELSE 4 END {$direction}");
        } else {
            $projects->orderBy($sort, $direction);
        }

        $projects = $projects->paginate(25)->withQueryString();

        return view('projectplannung.projects.index', compact('projects', 'tab', 'sort', 'direction'));
    }

    public function create()
    {
        return view('projectplannung.projects.create', ['statuses' => Project::STATUSES]);
    }

    public function show(int $project)
    {
        $project = $this->project($project);
        $notes = ProjectNote::on('tenant')
            ->where('project_id', $project->id)
            ->latest()
            ->get();
        $timeEntries = auth()->user()->hasModule('time_tracking')
            ? TimeEntry::on('tenant')->where('project_id', $project->id)->latest('entry_date')->latest()->get()
            : collect();
        $trackedMinutes = $timeEntries->sum('minutes');

        return view('projectplannung.projects.show', compact('project', 'notes', 'timeEntries', 'trackedMinutes'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $images = $data['images'] ?? [];
        $files = $data['files'] ?? [];
        unset($data['images'], $data['files']);
        $project = Project::on('tenant')->create($data);
        $this->storeMedia($project, $images, $files);

        return redirect()->route('projectplannung.projects.show', $project->id)->with('success', __('Project created.'));
    }

    public function edit(int $project)
    {
        $project = $this->project($project);

        return view('projectplannung.projects.edit', compact('project'))->with('statuses', Project::STATUSES);
    }

    public function image(int $project, int $image)
    {
        $project = $this->project($project);
        $path = $project->images[$image] ?? null;

        abort_unless(is_string($path) && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    public function file(int $project, int $file)
    {
        $project = $this->project($project);
        $fileData = $project->files[$file] ?? null;
        $path = $fileData['path'] ?? null;

        abort_unless(is_string($path) && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, $fileData['name'] ?? null);
    }

    public function update(Request $request, int $project)
    {
        $project = $this->project($project);
        $data = $this->validatedData($request);
        $images = $data['images'] ?? [];
        $files = $data['files'] ?? [];
        unset($data['images'], $data['files']);
        $project->update($data);
        $this->storeMedia($project, $images, $files);

        return redirect()->route('projectplannung.projects.index')->with('success', __('Project updated.'));
    }

    public function updateStatus(Request $request, int $project)
    {
        $project = $this->project($project);
        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(Project::STATUSES)),
        ]);
        $project->update($data);

        return redirect()->route('projectplannung.projects.show', $project->id)->with('success', __('Project status updated.'));
    }

    public function destroy(int $project)
    {
        $project = $this->project($project);
        $project->delete();

        return redirect()->route('projectplannung.projects.index')->with('success', 'Projekt gelöscht.');
    }

    public function storeNote(Request $request, int $project)
    {
        $project = $this->project($project);
        $data = $request->validate([
            'content' => 'required|string|max:5000',
        ]);

        ProjectNote::on('tenant')->create([
            'project_id' => $project->id,
            'content' => $data['content'],
            'author_name' => $request->user()->name,
        ]);

        return redirect()->route('projectplannung.projects.show', $project->id)->with('success', 'Notiz hinzugefügt.');
    }

    public function destroyNote(int $project, int $note)
    {
        $project = $this->project($project);
        $note = ProjectNote::on('tenant')
            ->where('project_id', $project->id)
            ->whereKey($note)
            ->firstOrFail();
        $note->delete();

        return redirect()->route('projectplannung.projects.show', $project->id)->with('success', 'Notiz gelöscht.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'status' => 'required|in:' . implode(',', array_keys(Project::STATUSES)),
            'priority' => 'required|in:' . implode(',', array_keys(Project::PRIORITIES)),
            'due_date' => 'nullable|date',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|max:5120',
            'files' => 'nullable|array|max:10',
            'files.*' => 'file|max:51200',
        ]);
    }

    private function storeMedia(Project $project, array $images, array $files): void
    {
        $directory = "projects/{$project->tenant_id}/{$project->id}";
        $storedImages = $project->images ?? [];
        $storedFiles = $project->files ?? [];

        foreach ($images as $image) {
            $storedImages[] = $image->store("{$directory}/images", 'public');
        }

        foreach ($files as $file) {
            $storedFiles[] = [
                'name' => $file->getClientOriginalName(),
                'path' => $file->store("{$directory}/files", 'public'),
            ];
        }

        if ($images || $files) {
            $project->update(['images' => $storedImages, 'files' => $storedFiles]);
        }
    }

    private function project(int $projectId): Project
    {
        return Project::on('tenant')->whereKey($projectId)->firstOrFail();
    }
}
