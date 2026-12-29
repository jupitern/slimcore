<?php

namespace SlimCore\Utils;
use Symfony\Component\Process\Process;

class Ffmpeg
{

    private string $ffmpegPath;
    private string $ffprobePath;

    public string $error = "";


    public function setFfmpegPath(string $path) : self
    {
        $this->ffmpegPath = $path;

        return $this;
    }


    public function setFfprobePath(string $path) : self
    {
        $this->ffprobePath = $path;

        return $this;
    }


    public function getVideoFrame(string $videoPath, string $frameTime = "00:00:01.00") : ?string
    {
        $this->error = "";

        $process = new Process([
            $this->ffmpegPath,
            "-y",
            "-ss",
            $frameTime,
            "-i",
            $videoPath,
            "-vframes",
            "1",
            "-f",
            "image2pipe",
            "pipe:1"
        ]);

        $process->run();

        if (!$process->isSuccessful()) {
            $this->error = $process->getErrorOutput();
            return null;
        }

        return $process->getOutput();
    }


    public function convertVideo(string $videoInPath, string $videoOutPath) : bool
    {
        $this->error = "";

        $process = new Process([
            $this->ffmpegPath,
            "-i",
            $videoInPath,
            "-c:v",
            "mpeg4",
            $videoOutPath
        ]);

        $process->run();

        if (!$process->isSuccessful()) {
            $this->error = $process->getErrorOutput();
        }

        return $process->isSuccessful();
    }


    public function convertLiveStreamChunk(string $path, string $filename, array|string $params) : bool
    {
        $this->error = "";

        $arguments = [
            $this->ffmpegPath,
            "-y",
            "-i",
            $path.DS.$filename,
        ];

        if (is_array($params)) {
            foreach ($params as $param) {
                if (!is_scalar($param) && !$param instanceof \Stringable) {
                    $this->error = "Invalid ffmpeg parameter";
                    return false;
                }
                $arguments[] = (string)$param;
            }
        } else {
            $arguments = array_merge($arguments, str_getcsv($params, ' ', '"', '\\'));
        }

        $stdoutFile = tempnam(sys_get_temp_dir(), "ffmpeg-out-");
        $stderrFile = tempnam(sys_get_temp_dir(), "ffmpeg-err-");

        if ($stdoutFile === false || $stderrFile === false) {
            $this->error = "Unable to create ffmpeg output files";
            return false;
        }

        $process = proc_open($arguments, [
            1 => ["file", $stdoutFile, "a"],
            2 => ["file", $stderrFile, "a"],
        ]);

        if (!is_resource($process)) {
            @unlink($stdoutFile);
            @unlink($stderrFile);
            $this->error = "Unable to start ffmpeg";
            return false;
        }

        $exitCode = proc_close($process);
        $this->error = file_get_contents($stderrFile) ?: "";
        @unlink($stdoutFile);
        @unlink($stderrFile);

        return $exitCode === 0;
    }


    public function getErrors() : string
    {
        return $this->error;
    }

}
