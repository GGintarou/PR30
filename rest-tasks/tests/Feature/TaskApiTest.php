<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_t01_to_t12_and_boundaries_and_filters(): void
    {
        // T01: GET /api/tasks -> 200, data array
        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertExactJson(['data' => []]);

        // T02: POST valid -> 201 + Location
        $create = $this->postJson('/api/tasks', [
            'title' => 'API test 01',
            'done' => false,
        ]);
        $create->assertCreated()
            ->assertHeader('Location')
            ->assertJsonPath('data.title', 'API test 01')
            ->assertJsonPath('data.done', false);
        $id = $create->json('data.id');
        $this->assertSame(1, Task::count());

        // T03: GET by id -> 200
        $this->getJson("/api/tasks/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.title', 'API test 01')
            ->assertJsonPath('data.done', false);

        // T04: PATCH {"done": true} -> 200, keeps title
        $this->patchJson("/api/tasks/{$id}", ['done' => true])
            ->assertOk()
            ->assertJsonPath('data.done', true)
            ->assertJsonPath('data.title', 'API test 01');

        // T05: PATCH {"title": "API test 01 updated"} -> 200, keeps done
        $this->patchJson("/api/tasks/{$id}", ['title' => 'API test 01 updated'])
            ->assertOk()
            ->assertJsonPath('data.title', 'API test 01 updated')
            ->assertJsonPath('data.done', true);

        // T07-T10: negative validation checks do not change DB count or record
        $this->postJson('/api/tasks', ['title' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->postJson('/api/tasks', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->postJson('/api/tasks', ['title' => str_repeat('a', 121)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->patchJson("/api/tasks/{$id}", ['done' => 'maybe'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['done']);

        $this->assertSame(1, Task::count());
        $this->assertSame('API test 01 updated', Task::find($id)->title);
        $this->assertTrue(Task::find($id)->done);

        // T11-T12: unknown id -> 404
        $this->getJson('/api/tasks/999999')->assertNotFound();
        $this->patchJson('/api/tasks/999999', ['done' => true])->assertNotFound();

        // Boundaries: 1 and 120 allowed (201)
        $this->postJson('/api/tasks', ['title' => 'A'])->assertCreated();
        $this->postJson('/api/tasks', ['title' => str_repeat('b', 120)])->assertCreated();

        // Filters: ?done=0, ?done=1, ?done=wrong
        $this->getJson('/api/tasks?done=0')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/tasks?done=1')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/tasks?done=wrong')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['done']);

        // T06: DELETE -> 204 empty body, repeat GET -> 404
        $del = $this->deleteJson("/api/tasks/{$id}");
        $del->assertNoContent();
        $this->assertSame('', $del->getContent());
        $this->getJson("/api/tasks/{$id}")->assertNotFound();
    }
}
