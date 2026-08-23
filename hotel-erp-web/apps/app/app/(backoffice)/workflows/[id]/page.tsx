import { WorkflowExecutionDetailPage } from "@/features/workflows/presentation/workflow-executions-page";

export default async function Page({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <WorkflowExecutionDetailPage executionId={id} />;
}