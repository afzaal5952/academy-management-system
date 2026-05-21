<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Enrollment extends Pivot
{
    // Important for Pivot models if you want to use them like regular models
    public $incrementing = true;
    protected $table = 'enrollments';

    // Status Constants matching the enum values in the database
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DROPPED = 'dropped';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'student_id', // Changed from user_id to student_id for better normalization
        'course_id', 
        'enrolled_at',
        'status'      // Added status (active/completed) for better tracking
    ];

    protected $casts = [
        'enrolled_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Relationship: The student who is enrolled.
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Relationship: The course being taken.
     */
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Relationship: Attendance records for this specific enrollment.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'enrollment_id');
    }

    /**
     * Relationship: Academic grades for this specific enrollment.
     */
    public function grades()
    {
        return $this->hasMany(Grade::class, 'enrollment_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope a query to only include active enrollments.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include completed enrollments.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope a query to only include dropped enrollments.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeDropped(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DROPPED);
    }

    /**
     * Scope a query to filter enrollments by a specific student.
     * Supports passing a Student instance or a student ID.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\Student|int $student
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForStudent(Builder $query, $student): Builder
    {
        $id = $student instanceof Student ? $student->id : $student;
        return $query->where('student_id', $id);
    }

    /**
     * Scope a query to filter enrollments by a specific course.
     * Supports passing a Course instance or a course ID.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\Course|int $course
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForCourse(Builder $query, $course): Builder
    {
        $id = $course instanceof Course ? $course->id : $course;
        return $query->where('course_id', $id);
    }

    /**
     * Scope a query to filter enrollments created on or after a given date.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \Carbon\Carbon|string $date
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeEnrolledAfter(Builder $query, $date): Builder
    {
        return $query->where('enrolled_at', '>=', $date);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Determine if the enrollment status is active.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Determine if the enrollment status is completed.
     *
     * @return bool
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Determine if the enrollment status is dropped.
     *
     * @return bool
     */
    public function isDropped(): bool
    {
        return $this->status === self::STATUS_DROPPED;
    }

    /**
     * Update the enrollment status to active.
     *
     * @return bool
     */
    public function markAsActive(): bool
    {
        return $this->update(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Update the enrollment status to completed.
     *
     * @return bool
     */
    public function markAsCompleted(): bool
    {
        return $this->update(['status' => self::STATUS_COMPLETED]);
    }

    /**
     * Update the enrollment status to dropped.
     *
     * @return bool
     */
    public function markAsDropped(): bool
    {
        return $this->update(['status' => self::STATUS_DROPPED]);
    }

    /*
    |--------------------------------------------------------------------------
    | Computed Attributes (Accessors)
    |--------------------------------------------------------------------------
    */

    /**
     * Get the number of days elapsed since the student enrolled.
     *
     * @return int
     */
    public function getDaysEnrolledAttribute(): int
    {
        return $this->enrolled_at ? $this->enrolled_at->diffInDays(now()) : 0;
    }

    /**
     * Get the human-readable formatted enrollment date.
     *
     * @return string
     */
    public function getFormattedEnrolledAtAttribute(): string
    {
        return $this->enrolled_at ? $this->enrolled_at->format('M d, Y') : '';
    }

    /**
     * Get the human-readable formatted status.
     *
     * @return string
     */
    public function getFormattedStatusAttribute(): string
    {
        return ucfirst($this->status);
    }

    /**
     * Calculate the average grade percentage for this enrollment.
     *
     * @return float
     */
    public function getAverageGradePercentageAttribute(): float
    {
        $grades = $this->grades;

        if ($grades->isEmpty()) {
            return 0.0;
        }

        $totalPercentage = $grades->sum(function ($grade) {
            return $grade->percentage;
        });

        return round($totalPercentage / $grades->count(), 2);
    }
}