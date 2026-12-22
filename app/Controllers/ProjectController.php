<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Database as DB;
use Core\Request;
use Core\Response;
use Core\Validator;
use Models\Clip;
use Models\RenderExport;
use Models\Scene;
use Models\VideoProject;
use Services\ProjectService;
use Services\QuotaService;

final class ProjectController extends Controller
{
    public function index(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $filters = [
            'status' => (string) $request->query('status', ''),
            'q' => (string) $request->query('q', ''),
        ];
        $page = max(1, (int) $request->query('page', 1));
        $projects = VideoProject::forWorkspace((int) $ws['id'], $filters, ($page - 1) * 20, 20);
        $this->render('projects/index', ['title' => 'Projects', 'projects' => $projects, 'filters' => $filters, 'page' => $page]);
    }

    public function create(Request $request): void
    {
        $ws = $this->requireWorkspace();
        if (!QuotaService::canCreateProject($ws)) {
            flash_put('error', 'Your plan allows more projects. Upgrade or archive an existing project.');
        }
        $this->render('projects/create', ['title' => 'New project', 'errors' => [], 'old' => []]);
    }

    public function store(Request $request): void
    {
        $ws = $this->requireWorkspace();
        $data = [
            'title' => trim((string) $request->input('title', '')),
            'description' => trim((string) $request->input('description', '')),
            'aspect_ratio' => (string) $request->input('aspect_ratio', '16:9'),
        ];
        $v = Validator::make($data, [
            'title' => 'required|min:2|max:160',
            'description' => 'max:2000',
            'aspect_ratio' => 'required|in:16:9,9:16,1:1,4:3',
        ]);
        if ($v->fails()) {
            $this->render('projects/create', ['title' => 'New project', 'errors' => $v->errors(), 'old' => $data]);
        }
        if (!QuotaService::canCreateProject($ws)) {
            flash_put('error', 'Project limit reached for your current plan.');
            Response::redirect('/projects/create');
        }
        $projectId = ProjectService::create((int) $ws['id'], (int) Auth::id(), $data);
        flash_put('success', 'Project created. Add scenes in the storyboard editor.');
        Response::redirect('/projects/' . $projectId);
    }

    public function show(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $scenes = Scene::forProject((int) $project['id']);
        $clips = Clip::forWorkspace((int) $ws['id'], ['project_id' => (int) $project['id']], 0, 50);
        $exports = RenderExport::forProject((int) $project['id']);
        $this->render('projects/show', compact('project', 'scenes', 'clips', 'exports') + ['title' => $project['title']]);
    }

    public function edit(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $this->render('projects/edit', ['title' => 'Edit project', 'project' => $project, 'errors' => [], 'old' => []]);
    }

    public function update(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        $data = [
            'title' => trim((string) $request->input('title', '')),
            'description' => trim((string) $request->input('description', '')),
            'aspect_ratio' => (string) $request->input('aspect_ratio', '16:9'),
        ];
        $v = Validator::make($data, ['title' => 'required|min:2|max:160', 'aspect_ratio' => 'required|in:16:9,9:16,1:1,4:3']);
        if ($v->fails()) {
            $this->render('projects/edit', ['title' => 'Edit project', 'project' => $project, 'errors' => $v->errors(), 'old' => $data]);
        }
        ProjectService::update($project, $data);
        flash_put('success', 'Project updated.');
        Response::redirect('/projects/' . $project['id']);
    }

    public function archive(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if ($project) {
            ProjectService::archive($project);
            flash_put('success', 'Project archived.');
        }
        Response::redirect('/projects');
    }

    public function destroy(Request $request, array $params): void
    {
        $ws = $this->requireWorkspace();
        $project = VideoProject::findOwned((int) $params['id'], (int) $ws['id']);
        if (!$project) {
            Response::fail('not_found', 'Project not found.', 404);
        }
        if (!ProjectService::canDelete($project)) {
            flash_put('error', 'This project has running or queued jobs. Cancel them before deleting.');
            Response::redirect('/projects/' . $project['id']);
        }
        ProjectService::delete((int) $project['id']);
        flash_put('success', 'Project deleted.');
        Response::redirect('/projects');
    }
}
