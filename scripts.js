function addExerciseToProfile(exerciseName) {
    console.log('Submitting exercise:', exerciseName);
    fetch('submit_exercise.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'exercise_name=' + encodeURIComponent(exerciseName)
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => Promise.reject(err));
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('Exercise request submitted successfully!');
        } else {
            throw new Error(data.message || 'Unknown error occurred');
        }
    })
    .catch(error => {
        console.error('Error details:', error);
        alert('Error submitting exercise request: ' + (error.message || 'Unknown error'));
    });
}

// Load approved exercises when the page loads
document.addEventListener('DOMContentLoaded', function() {
    loadUserProfile();
    loadApprovedExercises();
    updateProgress();
});

function markExerciseAsCompleted(exerciseName) {
    if (confirm('Have you completed this exercise?')) {
        fetch('complete_exercise.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'exercise_name=' + encodeURIComponent(exerciseName)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Exercise marked as completed!');
                //loadApprovedExercises(); // Reload the exercise list
                loadApprovedExercises2();
                
            } else {
                throw new Error(data.message || 'Unknown error occurred');
            }
        })
        .catch(error => {
            console.error('Error marking exercise as completed:', error);
            alert('Error marking exercise as completed: ' + (error.message || 'Unknown error'));
        });
    }
}
