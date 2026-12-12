package com.example.gymmanagement.ui

import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.fragment.app.Fragment
import androidx.recyclerview.widget.RecyclerView

/** Show a ViewModel's messages as toasts while the fragment's view lives. */
fun Fragment.showMessages(viewModel: BaseViewModel) {
    viewModel.message.observe(viewLifecycleOwner) { event ->
        event.take()?.let { Toast.makeText(requireContext(), it, Toast.LENGTH_SHORT).show() }
    }
}

/** Show a ViewModel's messages as toasts while the activity lives. */
fun AppCompatActivity.showMessages(viewModel: BaseViewModel) {
    viewModel.message.observe(this) { event ->
        event.take()?.let { Toast.makeText(this, it, Toast.LENGTH_SHORT).show() }
    }
}

/** Calls [action] when the list is scrolled to its end, to load the next page. */
fun RecyclerView.onEndReached(action: () -> Unit) {
    addOnScrollListener(object : RecyclerView.OnScrollListener() {
        override fun onScrolled(recyclerView: RecyclerView, dx: Int, dy: Int) {
            if (dy > 0 && !recyclerView.canScrollVertically(1)) action()
        }
    })
}
