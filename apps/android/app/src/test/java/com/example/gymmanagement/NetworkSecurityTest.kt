package com.example.gymmanagement

import org.junit.Assert.assertTrue
import org.junit.Test
import java.io.File

/**
 * NFR-SEC-07: the release app talks HTTPS only and never logs bodies.
 * Unit tests run from the app module folder, so paths are relative to it.
 */
class NetworkSecurityTest {
    private fun read(path: String) = File(path).readText()

    @Test
    fun nfrSec07_releaseBuildBlocksCleartextTraffic() {
        val release = read("build.gradle").substringAfter("release {").substringBefore("}")
        assertTrue(release.contains("usesCleartextTraffic: \"false\""))
        assertTrue(read("src/main/AndroidManifest.xml").contains("android:usesCleartextTraffic=\"\${usesCleartextTraffic}\""))
    }

    @Test
    fun nfrSec07_apiIsHttpsAndBodiesAreLoggedOnlyInDebugBuilds() {
        val client = read("src/main/java/com/example/gymmanagement/api/RetrofitClient.kt")
        assertTrue(client.contains("BASE_URL = \"https://"))
        assertTrue(client.contains("FLAG_DEBUGGABLE"))
        assertTrue(client.contains("redactHeader(\"Authorization\")"))
    }
}
