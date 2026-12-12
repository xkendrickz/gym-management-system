package com.example.gymmanagement.ui

import androidx.lifecycle.LiveData
import androidx.lifecycle.MutableLiveData
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.gymmanagement.api.apiMessage
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch
import retrofit2.Response
import java.io.IOException

/** A value that is handled once, such as a toast message. */
class Event<out T>(private val content: T) {
    private var handled = false

    fun take(): T? = if (handled) null else {
        handled = true
        content
    }
}

/**
 * Shared base for the screens' ViewModels: a loading flag, one-off messages
 * and an API call helper that shows the API's own error message.
 */
open class BaseViewModel : ViewModel() {
    private val _loading = MutableLiveData(false)
    val loading: LiveData<Boolean> = _loading

    private val _message = MutableLiveData<Event<String>>()
    val message: LiveData<Event<String>> = _message

    protected fun notify(text: String) {
        _message.value = Event(text)
    }

    /**
     * Runs [request]; on success passes the body to [onSuccess], otherwise
     * shows the API's message, or [fallback] when it has none. [onDone]
     * runs after either.
     */
    protected fun <T> call(
        fallback: String,
        request: suspend () -> Response<T>,
        onDone: () -> Unit = {},
        onSuccess: (T) -> Unit,
    ) {
        viewModelScope.launch {
            _loading.value = true
            try {
                val response = request()
                val body = response.body()
                if (response.isSuccessful && body != null) {
                    onSuccess(body)
                } else {
                    notify(response.apiMessage(fallback))
                }
            } catch (e: CancellationException) {
                throw e
            } catch (e: IOException) {
                notify("Tidak dapat terhubung ke server.")
            } catch (e: Exception) {
                notify(fallback)
            } finally {
                _loading.value = false
                onDone()
            }
        }
    }
}
